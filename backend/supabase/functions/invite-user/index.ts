import { createClient } from "npm:@supabase/supabase-js@2";
import { SESv2Client, SendEmailCommand } from "https://esm.sh/@aws-sdk/client-sesv2@3.637.0?target=deno&bundle";
import { createCircuitBreaker } from "../_shared/circuit-breaker.ts";
import { sendSmtpEmail, smtpConfigFromEnv } from "../_shared/smtp-email.ts";
import {
  isStrongPassword, PASSWORD_RULES_MESSAGE, passwordContainsPersonalInfo, PERSONAL_INFO_MESSAGE,
} from "../_shared/password-rules.ts";

const sesBreaker = createCircuitBreaker({ name: "ses-invite", failureThreshold: 3, cooldownMs: 60_000, timeoutMs: 15_000 });

const cors = {
  "Access-Control-Allow-Origin": "*",
  "Access-Control-Allow-Headers": "authorization, apikey, content-type, x-client-info",
  "Access-Control-Allow-Methods": "GET, POST, OPTIONS",
};
const json = (body: unknown, status = 200) =>
  new Response(JSON.stringify(body), {
    status,
    headers: { ...cors, "Content-Type": "application/json", "Cache-Control": "no-store" },
  });

const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
/** Login username format (profiles.username / user_invitations.username). */
const USERNAME_RE = /^[a-z0-9_-]{3,64}$/;

function escapeHtml(value: string) {
  return value.replace(/[&<>"']/g, (c) =>
    ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c] ?? c),
  );
}

async function sha256(value: string): Promise<string> {
  const digest = await crypto.subtle.digest(
    "SHA-256",
    new TextEncoder().encode(value),
  );
  return Array.from(new Uint8Array(digest))
    .map((b) => b.toString(16).padStart(2, "0"))
    .join("");
}

function randomToken(): string {
  const bytes = crypto.getRandomValues(new Uint8Array(32));
  return Array.from(bytes)
    .map((b) => b.toString(16).padStart(2, "0"))
    .join("");
}

/** Verify the caller is an active administrator; return the db client and userId. */
async function authenticate(
  request: Request,
  db: ReturnType<typeof createClient>,
): Promise<{ userId: string } | null> {
  const token = request.headers.get("Authorization")?.replace(/^Bearer\s+/i, "");
  if (!token) return null;
  const { data: { user }, error } = await db.auth.getUser(token);
  if (error || !user) return null;
  const { data: profile } = await db
    .from("profiles")
    .select("role, status")
    .eq("id", user.id)
    .single();
  if (profile?.role !== "administrator" || profile.status !== "active") return null;
  return { userId: user.id };
}

/**
 * Task REG: an existing account may receive and use a set-password invitation ONLY when it is an approved, active
 * client of the invitation's company and has no password yet (Existing Client registrations are created without
 * one). Every other existing account still gets "account_exists": no duplicate account, no password overwrite.
 */
async function canSetFirstPassword(
  db: ReturnType<typeof createClient>,
  userId: string,
  role: string,
  clientId: string | null,
): Promise<boolean> {
  if (role !== "client" || !clientId) return false;
  const { data: profile, error } = await db
    .from("profiles")
    .select("role, client_id, status, approval_status")
    .eq("id", userId)
    .maybeSingle();
  if (error || !profile || profile.role !== "client" || profile.client_id !== clientId
    || profile.status !== "active" || profile.approval_status !== "approved") return false;
  const { data: hasPassword, error: passwordError } = await db.rpc("auth_user_has_password", { p_user_id: userId });
  return !passwordError && hasPassword === false;
}

async function sendInvitationEmail(opts: {
  email: string;
  role: string;
  token: string;
  clientName: string | null;
  maxDevices: number;
  expiresAt: string;
  invitationMessage: string | null;
  username?: string | null;
}): Promise<void> {
  const region = Deno.env.get("AWS_SES_REGION") || Deno.env.get("AWS_REGION") || "eu-north-1";
  const accessKeyId = Deno.env.get("AWS_SES_ACCESS_KEY_ID") || Deno.env.get("AWS_ACCESS_KEY_ID");
  const secretAccessKey = Deno.env.get("AWS_SES_SECRET_ACCESS_KEY") || Deno.env.get("AWS_SECRET_ACCESS_KEY");
  const from = Deno.env.get("SES_FROM_EMAIL");
  // SMTP (SMTP_* secrets, e.g. Amazon SES SMTP) when set, otherwise the SES API (AWS_SES_* + SES_FROM_EMAIL).
  const smtp = smtpConfigFromEnv();
  if (!smtp && (!accessKeyId || !secretAccessKey || !from)) {
    throw Error("Invitation email is not configured. Set the SMTP_* or SES secrets in Supabase.");
  }
  const appUrl = Deno.env.get("APP_URL")?.replace(/\/$/, "");
  if (!appUrl) {
    throw Error("APP_URL is not configured. Cannot generate invitation link.");
  }
  const inviteUrl = `${appUrl}/invite?token=${encodeURIComponent(opts.token)}`;
  const expirationDate = new Date(opts.expiresAt).toLocaleDateString("en-US", {
    year: "numeric", month: "long", day: "numeric",
  });

  const companyLine = opts.clientName
    ? `<p><strong>Company:</strong> ${escapeHtml(opts.clientName)}</p>`
    : "";
  const messageLine = opts.invitationMessage
    ? `<p><strong>Invitation Message:</strong></p><p>${escapeHtml(opts.invitationMessage)}</p>`
    : "";

  // Client portal access email: one email with the approval, the login email (username), the company, the
  // administrator's message, a "Set your password" button (one-time link) and the login page.
  const loginUrl = `${appUrl}/login`;
  const clientMessage = opts.invitationMessage
    ? `<p style="margin:16px 0;padding:12px 16px;border-left:4px solid #17a2b8;background:#f4fbfc;">${escapeHtml(opts.invitationMessage).replace(/\n/g, "<br/>")}</p>`
    : "";
  const clientEmail = {
    subject: "AIAPAIT Client Portal – Your account is approved",
    html: `
<h2>AIAPAIT Client Portal &ndash; Your account is approved</h2>
${clientMessage}
<table cellpadding="6" style="border-collapse:collapse;margin:12px 0;">
  <tr><td><strong>Login email:</strong></td><td>${escapeHtml(opts.email)}</td></tr>
  ${opts.username ? `<tr><td><strong>Username:</strong></td><td>${escapeHtml(opts.username)}</td></tr>` : ""}
  ${opts.clientName ? `<tr><td><strong>Company:</strong></td><td>${escapeHtml(opts.clientName)}</td></tr>` : ""}
  <tr><td><strong>Login page:</strong></td><td><a href="${loginUrl}">${escapeHtml(loginUrl)}</a></td></tr>
</table>
<h3>Step 1 &ndash; Set your password</h3>
<p><a href="${inviteUrl}" style="display:inline-block;padding:12px 24px;background:#17a2b8;color:#fff;text-decoration:none;border-radius:4px;font-weight:bold;">SET YOUR PASSWORD</a></p>
<p>If the button does not work, open this link:<br/><a href="${inviteUrl}">${escapeHtml(inviteUrl)}</a></p>
<h3>Step 2 &ndash; Log in</h3>
<p>Log in at <a href="${loginUrl}">${escapeHtml(loginUrl)}</a> with your email address${opts.username ? " or your username" : ""} and the password you set.</p>
<p><strong>Important:</strong></p>
<ul>
  <li>The password link works once and expires on ${expirationDate}. Ask the AIAPAIT Administration Team to resend it if it expires.</li>
  <li>For your security we never send passwords by email.</li>
  <li>If you did not register for the AIAPAIT Client Portal, please ignore this email or contact us.</li>
</ul>
<p>Best regards,<br/>AIAPAIT Administration Team</p>`.trim(),
  };

  const adminHtml = `
<h2>AIP&amp;T &ndash; Company Invitation</h2>
<p>Hello,</p>
<p>You have been invited to join the AIP&amp;T Management System.</p>
<p>Please review your invitation details below:</p>
${companyLine}
<p><strong>Email:</strong> ${escapeHtml(opts.email)}</p>
<p><strong>Maximum Allowed Devices:</strong> ${opts.maxDevices}</p>
${messageLine}
<h3>Verify Your Company Invitation</h3>
<p>To verify your invitation and register your account, please click the secure registration link below:</p>
<p><a href="${inviteUrl}" style="display:inline-block;padding:12px 24px;background:#17a2b8;color:#fff;text-decoration:none;border-radius:4px;font-weight:bold;">VERIFY COMPANY INVITATION &amp; REGISTER</a></p>
<p>Registration Link:<br/><a href="${inviteUrl}">${escapeHtml(inviteUrl)}</a></p>
<p>Please complete the registration process by verifying your invitation and setting your password.</p>
<p>Once your registration is successfully completed, your account will be activated and associated with your assigned company.</p>
<p><strong>Invitation Expiration:</strong> ${expirationDate}</p>
<p><strong>Important:</strong></p>
<ul>
  <li>This invitation can only be used once.</li>
  <li>The registration link will expire on the date indicated above.</li>
  <li>Your company assignment and maximum device limit are managed by AIP&amp;T Administration.</li>
  <li>If you did not expect this invitation, please contact the AIP&amp;T Administration Team.</li>
</ul>
<p>Best regards,<br/>AIP&amp;T Administration Team</p>`.trim();

  const subject = opts.role === "client" ? clientEmail.subject : "AIP&T – Verify Your Company Invitation";
  const html = opts.role === "client" ? clientEmail.html : adminHtml;
  if (smtp) {
    await sesBreaker.call(() => sendSmtpEmail(smtp, { to: opts.email, subject, html }));
    return;
  }
  const ses = new SESv2Client({ region, credentials: { accessKeyId: accessKeyId!, secretAccessKey: secretAccessKey! } });
  await sesBreaker.call(() => ses.send(
    new SendEmailCommand({
      FromEmailAddress: from!,
      Destination: { ToAddresses: [opts.email] },
      Content: { Simple: { Subject: { Data: subject, Charset: "UTF-8" }, Body: { Html: { Data: html, Charset: "UTF-8" } } } },
    }),
  ));
}

Deno.serve(async (request) => {
  if (request.method === "OPTIONS") return new Response(null, { status: 200, headers: cors });

  const db = createClient(
    Deno.env.get("SUPABASE_URL")!,
    Deno.env.get("SUPABASE_SERVICE_ROLE_KEY")!,
    { auth: { autoRefreshToken: false, persistSession: false } },
  );

  // ── GET /invite-user?action=verify&token=... ──────────────────────────────
  if (request.method === "GET") {
    const url = new URL(request.url);
    if (url.searchParams.get("action") !== "verify") {
      return json({ error: "Unknown action." }, 400);
    }
    const rawToken = url.searchParams.get("token")?.trim() ?? "";
    if (rawToken.length < 32) {
      return json({ error: "This invitation link is invalid." }, 400);
    }
    const tokenHash = await sha256(rawToken);
    const { data: inv, error } = await db
      .from("user_invitations")
      .select("id, email, role, client_id, max_devices, expires_at, consumed_at, revoked_at, full_name, client:clients(company_name)")
      .eq("token_hash", tokenHash)
      .maybeSingle();
    if (error) return json({ error: "Unable to verify invitation." }, 500);
    if (!inv) return json({ code: "invalid", error: "This invitation link is invalid." }, 400);
    if (inv.revoked_at) return json({ code: "revoked", error: "This invitation has been revoked by an administrator." }, 410);
    if (inv.consumed_at) return json({ code: "consumed", error: "This invitation has already been used." }, 410);
    if (new Date(inv.expires_at) <= new Date()) return json({ code: "expired", error: "This invitation has expired. Ask the administrator to resend it." }, 410);

    const clientRow = Array.isArray(inv.client) ? inv.client[0] : inv.client;
    return json({
      valid: true,
      invitation_id: inv.id,
      email: inv.email,
      role: inv.role,
      client_name: clientRow?.company_name ?? null,
      max_devices: inv.max_devices,
      full_name: inv.full_name ?? null,
    });
  }

  if (request.method !== "POST") return json({ error: "Method not allowed." }, 405);

  const body = await request.json().catch(() => null);
  if (!body || typeof body !== "object") return json({ error: "Invalid request body." }, 400);
  const action = String(body.action ?? "");

  // ── POST accept (public — no admin auth needed) ───────────────────────────
  if (action === "accept") {
    const rawToken = String(body.token ?? "").trim();
    const fullName = String(body.full_name ?? "").trim();
    const password = String(body.password ?? "");

    if (rawToken.length < 32) return json({ error: "Invalid invitation token." }, 400);
    if (!fullName || fullName.length < 2) return json({ error: "Full name must be at least 2 characters." }, 400);
    // Same rules as the /invite page (frontend/src/lib/auth/password-rules.ts).
    if (!isStrongPassword(password)) return json({ code: "weak_password", field: "password", error: PASSWORD_RULES_MESSAGE }, 400);

    const tokenHash = await sha256(rawToken);
    const { data: inv, error: invError } = await db
      .from("user_invitations")
      .select("id, email, role, client_id, max_devices, expires_at, consumed_at, revoked_at, invited_by, username")
      .eq("token_hash", tokenHash)
      .maybeSingle();
    if (invError) return json({ error: "Unable to verify invitation." }, 500);
    if (!inv) return json({ code: "invalid", error: "This invitation link is invalid." }, 400);
    if (inv.revoked_at) return json({ code: "revoked", error: "This invitation has been revoked." }, 410);
    if (inv.consumed_at) return json({ code: "consumed", error: "This invitation has already been used." }, 410);
    if (new Date(inv.expires_at) <= new Date()) return json({ code: "expired", error: "This invitation has expired." }, 410);
    if (passwordContainsPersonalInfo(password, fullName, inv.email)) {
      return json({ code: "weak_password", field: "password", error: PERSONAL_INFO_MESSAGE }, 400);
    }

    // Check if account already exists for this email (idempotency guard)
    const { data: existingResult, error: lookupError } = await db.rpc("find_auth_user_id_by_email", {
      p_email: inv.email,
    });
    if (lookupError) return json({ error: "Unable to verify invitation." }, 500);
    if (existingResult) {
      const existingId = String(existingResult);
      // Task REG: an approved Existing Client account without a password sets its FIRST password here; the account,
      // profile and company link stay as they are. Anything else: refused, never a second account.
      if (!(await canSetFirstPassword(db, existingId, inv.role, inv.client_id))) {
        return json({ code: "account_exists", error: "An account with this email already exists." }, 409);
      }
      // Single use: claim the invitation first, so a retry or a parallel request cannot use it again.
      const acceptedAt = new Date().toISOString();
      const { data: claimed, error: claimError } = await db
        .from("user_invitations")
        .update({ consumed_at: acceptedAt, claimed_by: existingId })
        .eq("id", inv.id)
        .is("consumed_at", null)
        .is("revoked_at", null)
        .select("id")
        .maybeSingle();
      if (claimError) return json({ error: "Unable to verify invitation." }, 500);
      if (!claimed) return json({ code: "consumed", error: "This invitation has already been used." }, 410);

      // Clearing password_setup_required (set by the Existing Client registration) lets the account sign in.
      const { error: passwordError } = await db.auth.admin.updateUserById(existingId, {
        password,
        app_metadata: { password_setup_required: false },
      });
      if (passwordError) {
        // Give the invitation back so the client can try again with the same link.
        await db.from("user_invitations").update({ consumed_at: null, claimed_by: null }).eq("id", inv.id);
        return json({ error: "Unable to set your password. Try again or contact the administrator." }, 500);
      }
      await db.from("audit_logs").insert({
        actor_id: existingId,
        entity_type: "user_invitation",
        entity_id: inv.id,
        action: "update",
        before_data: null,
        after_data: { accepted: true, existing_account: true, password_set: true },
      });
      return json({ success: true });
    }

    // Single use (L5a): claim the invitation BEFORE creating the account, so a parallel accept with the same link gets
    // "already used" instead of a second createUser and a raw 500. Released again if the account cannot be created.
    const { data: claimedNew, error: claimNewError } = await db
      .from("user_invitations")
      .update({ consumed_at: new Date().toISOString() })
      .eq("id", inv.id)
      .is("consumed_at", null)
      .is("revoked_at", null)
      .select("id")
      .maybeSingle();
    if (claimNewError) return json({ error: "Unable to verify invitation." }, 500);
    if (!claimedNew) return json({ code: "consumed", error: "This invitation has already been used." }, 410);
    const releaseInvitation = () =>
      db.from("user_invitations").update({ consumed_at: null, claimed_by: null }).eq("id", inv.id).then(() => undefined, () => undefined);

    // Create the auth user via admin API
    const { data: created, error: createError } = await db.auth.admin.createUser({
      email: inv.email,
      password,
      email_confirm: true,
      user_metadata: {
        full_name: fullName,
        invited: true,
        role: inv.role,
      },
    });
    if (createError || !created?.user) {
      await releaseInvitation();
      // Technical Auth text goes to the log only.
      const code = (createError as { code?: string } | null)?.code;
      console.error(JSON.stringify({ level: "error", message: "invite_accept_create_user_failed", code: code ?? "unknown", error: createError?.message ?? "no user returned" }));
      if (code === "email_exists" || code === "user_already_exists") {
        return json({ code: "account_exists", error: "An account with this email already exists." }, 409);
      }
      return json({ error: "Unable to create your account. Try again or contact the administrator." }, 500);
    }
    const userId = created.user.id;

    // Insert profile row (the trigger may have already created one; upsert to be safe).
    // Administrator-invited users are pre-approved (CLAUDE.md): active AND approved when they accept, approved by
    // the administrator who sent the invitation — never left in "Need approval".
    const profileInsert: Record<string, unknown> = {
      id: userId,
      full_name: fullName,
      role: inv.role,
      status: "active",
      account_status: "active",
      approval_status: "approved",
      approved_at: new Date().toISOString(),
      approved_by: inv.invited_by ?? null,
      max_devices: inv.max_devices,
    };
    if (inv.role === "client" && inv.client_id) {
      profileInsert.client_id = inv.client_id;
    }
    // Login username from the registration, only while no other account uses it (else: email login only).
    if (inv.username) {
      const { data: owner } = await db.from("profiles").select("id").eq("username", inv.username).maybeSingle();
      if (!owner) profileInsert.username = inv.username;
    }
    let { error: profileError } = await db
      .from("profiles")
      .upsert(profileInsert, { onConflict: "id" });
    if (profileError?.code === "23505" && profileInsert.username) {
      // Taken at the same moment by another account: keep the account, without the username.
      delete profileInsert.username;
      ({ error: profileError } = await db.from("profiles").upsert(profileInsert, { onConflict: "id" }));
    }
    if (profileError) {
      // Clean up the created auth user to avoid orphaned accounts
      await db.auth.admin.deleteUser(userId).catch(() => undefined);
      await releaseInvitation();
      return json({ error: "Account created but profile setup failed. Contact an administrator." }, 500);
    }

    // Invitation already consumed above; record who claimed it (the account works either way).
    const { error: claimedByError } = await db.from("user_invitations").update({ claimed_by: userId }).eq("id", inv.id);
    if (claimedByError) console.error(JSON.stringify({ level: "error", message: "invite_accept_claimed_by_failed", error: claimedByError.message }));

    return json({ success: true });
  }

  // All remaining actions require administrator auth
  const caller = await authenticate(request, db);
  if (!caller) return json({ error: "Administrator access is required." }, 403);

  // ── POST create ───────────────────────────────────────────────────────────
  if (action === "create") {
    const email = String(body.email ?? "").trim().toLowerCase();
    const role = String(body.role ?? "");
    const clientId: string | null = body.client_id ? String(body.client_id) : null;
    const maxDevices = Number(body.max_devices ?? 1);
    const invitationMessage: string | null = body.invitation_message ? String(body.invitation_message).trim() : null;
    // Client login username (from the approved registration). Invalid or missing: none (email login only).
    const requestedUsername = typeof body.username === "string" ? body.username.trim().toLowerCase() : "";
    let username: string | null = role === "client" && USERNAME_RE.test(requestedUsername) ? requestedUsername : null;
    // Suggested full name for /invite (clients: the registration contact person). Plain text, at most 255 characters.
    const fullName = typeof body.full_name === "string" ? body.full_name.replace(/[\u0000-\u001f\u007f]/g, " ").trim().slice(0, 255) || null : null;

    if (!EMAIL_RE.test(email)) return json({ error: "A valid email address is required." }, 400);
    if (!["administrator", "client"].includes(role)) return json({ error: "Role must be 'administrator' or 'client'." }, 400);
    if (role === "client" && !clientId) return json({ error: "A client must be selected for the client role." }, 400);
    if (maxDevices < 1 || maxDevices > 10) return json({ error: "Max devices must be between 1 and 10." }, 400);

    // Check no active account for this email already exists. Task REG exception: an approved client of this company
    // whose account has no password yet (Existing Client registration) gets the set-password invitation.
    const { data: existingUserId, error: lookupError } = await db.rpc("find_auth_user_id_by_email", { p_email: email });
    if (lookupError) return json({ error: "Unable to check the email address." }, 500);
    const existingAccount = Boolean(existingUserId);
    if (existingAccount && !(await canSetFirstPassword(db, String(existingUserId), role, clientId))) {
      return json({ code: "account_exists", error: "An account with this email already exists." }, 409);
    }

    // A repeat invitation without a username (e.g. Retry) keeps the username of this email's earlier invitation.
    if (role === "client" && !username) {
      const { data: earlier } = await db
        .from("user_invitations")
        .select("username")
        .eq("email", email)
        .not("username", "is", null)
        .order("created_at", { ascending: false })
        .limit(1)
        .maybeSingle();
      username = earlier?.username ?? null;
    }
    // A username another account already has is neither stored nor emailed (the client would get one that never works).
    if (username) {
      const { data: owner } = await db.from("profiles").select("id").eq("username", username).maybeSingle();
      if (owner) username = null;
    }

    // The partial unique index on (lower(email)) where active enforces one-active-per-email.
    // Revoke any existing active invitation for this email first (makes resend idempotent).
    await db
      .from("user_invitations")
      .update({ revoked_at: new Date().toISOString() })
      .eq("email", email)
      .is("consumed_at", null)
      .is("revoked_at", null);

    const rawToken = randomToken();
    const tokenHash = await sha256(rawToken);
    const expiresAt = new Date(Date.now() + 7 * 24 * 60 * 60 * 1000).toISOString();

    const { data: invitation, error: insertError } = await db
      .from("user_invitations")
      .insert({
        email,
        role,
        client_id: clientId,
        max_devices: maxDevices,
        invitation_message: invitationMessage,
        username,
        full_name: fullName,
        token_hash: tokenHash,
        expires_at: expiresAt,
        invited_by: caller.userId,
        created_by: caller.userId,
      })
      .select("id")
      .single();
    if (insertError || !invitation) {
      if (insertError) console.error(JSON.stringify({ level: "error", message: "invite_create_insert_failed", error: insertError.message }));
      return json({ error: "Unable to create the invitation. Please try again." }, 500);
    }

    // Look up client name for email
    let clientName: string | null = null;
    if (clientId) {
      const { data: client } = await db
        .from("clients")
        .select("company_name")
        .eq("id", clientId)
        .single();
      clientName = client?.company_name ?? null;
    }

    let emailDelivered = true;
    try {
      await sendInvitationEmail({ email, role, token: rawToken, clientName, maxDevices, expiresAt, invitationMessage, username });
    } catch (error) {
      emailDelivered = false;
      console.error(JSON.stringify({ level: "error", message: "invite_email_failed", error: error instanceof Error ? error.message : "unknown" }));
    }

    // Audit log — never expose the token hash
    await db.from("audit_logs").insert({
      actor_id: caller.userId,
      entity_type: "user_invitation",
      entity_id: invitation.id,
      action: "create",
      before_data: null,
      after_data: { email, role, client_id: clientId, max_devices: maxDevices, expires_at: expiresAt, email_delivered: emailDelivered, existing_account: existingAccount },
    });

    return json({ invitation_id: invitation.id, email_delivered: emailDelivered });
  }

  // ── POST resend ───────────────────────────────────────────────────────────
  if (action === "resend") {
    const invitationId = String(body.invitation_id ?? "");
    if (!invitationId) return json({ error: "invitation_id is required." }, 400);

    const { data: inv, error: fetchError } = await db
      .from("user_invitations")
      .select("id, email, role, client_id, max_devices, invitation_message, username, full_name, consumed_at, revoked_at, client:clients(company_name)")
      .eq("id", invitationId)
      .maybeSingle();
    if (fetchError || !inv) return json({ error: "Invitation not found." }, 404);
    if (inv.consumed_at) return json({ error: "This invitation has already been accepted." }, 409);
    // Task REG: an existing account gets a new link only while it may still set its first password.
    const { data: resendUserId, error: resendLookupError } = await db.rpc("find_auth_user_id_by_email", { p_email: inv.email });
    if (resendLookupError) return json({ error: "Unable to check the email address." }, 500);
    if (resendUserId && !(await canSetFirstPassword(db, String(resendUserId), inv.role, inv.client_id))) {
      return json({ code: "account_exists", error: "An account with this email already exists." }, 409);
    }

    // Revoke the old token
    await db
      .from("user_invitations")
      .update({ revoked_at: new Date().toISOString(), updated_by: caller.userId })
      .eq("id", invitationId);

    const rawToken = randomToken();
    const tokenHash = await sha256(rawToken);
    const expiresAt = new Date(Date.now() + 7 * 24 * 60 * 60 * 1000).toISOString();
    const clientRow = Array.isArray(inv.client) ? inv.client[0] : inv.client;

    const { data: newInv, error: insertError } = await db
      .from("user_invitations")
      .insert({
        email: inv.email,
        role: inv.role,
        client_id: inv.client_id,
        max_devices: inv.max_devices,
        invitation_message: inv.invitation_message,
        username: inv.username ?? null,
        full_name: inv.full_name ?? null,
        token_hash: tokenHash,
        expires_at: expiresAt,
        invited_by: caller.userId,
        created_by: caller.userId,
      })
      .select("id")
      .single();
    if (insertError || !newInv) {
      if (insertError) console.error(JSON.stringify({ level: "error", message: "invite_resend_insert_failed", error: insertError.message }));
      return json({ error: "Unable to resend the invitation. Please try again." }, 500);
    }

    let emailDelivered = true;
    try {
      await sendInvitationEmail({
        email: inv.email, role: inv.role, token: rawToken,
        clientName: clientRow?.company_name ?? null,
        maxDevices: inv.max_devices, expiresAt,
        invitationMessage: inv.invitation_message ?? null,
        username: inv.username ?? null,
      });
    } catch (error) {
      emailDelivered = false;
      console.error(JSON.stringify({ level: "error", message: "invite_email_failed", error: error instanceof Error ? error.message : "unknown" }));
    }

    // Audit log
    await db.from("audit_logs").insert({
      actor_id: caller.userId,
      entity_type: "user_invitation",
      entity_id: newInv.id,
      action: "update",
      before_data: { previous_invitation_id: invitationId, email: inv.email, action: "resend_revoked_previous" },
      after_data: { email: inv.email, role: inv.role, new_invitation_id: newInv.id, expires_at: expiresAt, email_delivered: emailDelivered },
    });

    return json({ invitation_id: newInv.id, email_delivered: emailDelivered });
  }

  // ── POST revoke ───────────────────────────────────────────────────────────
  if (action === "revoke") {
    const invitationId = String(body.invitation_id ?? "");
    if (!invitationId) return json({ error: "invitation_id is required." }, 400);

    const { data: inv } = await db
      .from("user_invitations")
      .select("id, consumed_at, revoked_at")
      .eq("id", invitationId)
      .maybeSingle();
    if (!inv) return json({ error: "Invitation not found." }, 404);
    if (inv.consumed_at) return json({ error: "This invitation has already been accepted and cannot be revoked." }, 409);
    if (inv.revoked_at) return json({ revoked: true }); // idempotent

    await db
      .from("user_invitations")
      .update({ revoked_at: new Date().toISOString(), updated_by: caller.userId })
      .eq("id", invitationId);

    // Audit log
    await db.from("audit_logs").insert({
      actor_id: caller.userId,
      entity_type: "user_invitation",
      entity_id: invitationId,
      action: "update",
      before_data: { status: "pending" },
      after_data: { status: "revoked", revoked_at: new Date().toISOString() },
    });

    return json({ revoked: true });
  }

  // ── POST list (admin only — returns pending invitations) ──────────────────
  if (action === "list") {
    const { data: rows, error: listError } = await db
      .from("user_invitations")
      .select("id, email, role, client_id, max_devices, expires_at, consumed_at, revoked_at, created_at, invited_by, client:clients(company_name), inviter:profiles!user_invitations_invited_by_fkey(full_name)")
      .order("created_at", { ascending: false })
      .limit(200);
    if (listError) return json({ error: "Unable to load invitations." }, 500);

    const mapped = (rows ?? []).map((row) => {
      const clientRow = Array.isArray(row.client) ? row.client[0] : row.client;
      const inviterRow = Array.isArray(row.inviter) ? row.inviter[0] : row.inviter;
      const now = new Date();
      let status: string;
      if (row.consumed_at) status = "accepted";
      else if (row.revoked_at) status = "revoked";
      else if (new Date(row.expires_at) <= now) status = "expired";
      else status = "pending";
      return {
        id: row.id,
        email: row.email,
        role: row.role,
        client_id: row.client_id,
        client_name: clientRow?.company_name ?? null,
        max_devices: row.max_devices,
        expires_at: row.expires_at,
        consumed_at: row.consumed_at,
        revoked_at: row.revoked_at,
        created_at: row.created_at,
        invited_by_name: inviterRow?.full_name ?? null,
        status,
      };
    });
    return json(mapped);
  }

  return json({ error: "Unknown action." }, 400);
});

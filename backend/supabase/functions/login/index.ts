import { createClient } from "npm:@supabase/supabase-js@2";
import { parseUserAgent } from "../_shared/parse-user-agent.ts";
import { runInBackground, sendEmail } from "../_shared/send-email.ts";

const cors = {
  "Access-Control-Allow-Origin": "*",
  "Access-Control-Allow-Headers": "authorization, apikey, content-type, x-client-info",
  "Access-Control-Allow-Methods": "POST, OPTIONS",
};
const json = (body: unknown, status = 200) => new Response(JSON.stringify(body), { status, headers: { ...cors, "Content-Type": "application/json" } });
const MAX_FAILED_ATTEMPTS = 5;

const escapeHtml = (value: string) =>
  value.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#39;");

/**
 * "Successful login" email to a CLIENT after every successful login (user decision 2026-12-23). Sent after the
 * response (never slows the login); a failure is only logged. Staff are not emailed.
 */
function notifyClientLogin(opts: { email: string; fullName: string | null; ip: string | null; userAgent: string | null }) {
  runInBackground("login_notification_email", async () => {
    const when = new Date().toLocaleString("en-GB", { timeZone: "Asia/Riyadh", dateStyle: "long", timeStyle: "short" });
    const device = parseUserAgent(opts.userAgent).device_name;
    const appUrl = Deno.env.get("APP_URL")?.replace(/\/$/, "");
    const changePassword = appUrl ? `<a href="${appUrl}/change-password">change your password</a>` : "change your password";
    await sendEmail({
      to: opts.email,
      subject: "AIAPAIT Client Portal – Successful login",
      html: `
<h2>AIAPAIT Client Portal &ndash; Successful login</h2>
<p>Hello${opts.fullName ? ` ${escapeHtml(opts.fullName)}` : ""},</p>
<p>You have successfully logged in to your AIAPAIT Client Portal account.</p>
<table cellpadding="6" style="border-collapse:collapse;margin:12px 0;">
  <tr><td><strong>Account:</strong></td><td>${escapeHtml(opts.email)}</td></tr>
  <tr><td><strong>Date and time:</strong></td><td>${escapeHtml(when)} (Saudi Arabia time)</td></tr>
  <tr><td><strong>Device:</strong></td><td>${escapeHtml(device)}</td></tr>
  ${opts.ip ? `<tr><td><strong>IP address:</strong></td><td>${escapeHtml(opts.ip)}</td></tr>` : ""}
</table>
<p>If this was you, no action is needed.</p>
<p><strong>If this was not you,</strong> please ${changePassword} right away and contact the AIAPAIT Administration Team.</p>
<p>Best regards,<br/>AIAPAIT Administration Team</p>`.trim(),
    });
    structuredLog("info", "login_notification_email_sent", {});
  });
}

/**
 * L5a: "Successful login" email for a login finished through device approval (the new device never returns
 * `ok` from this function). Called server-side by /api/auth/device-approve with the approving user's own token.
 * Sends only for a request of that user approved in the last 2 minutes, so it cannot be replayed later.
 */
async function notifyDeviceApprovedLogin(request: Request, admin: ReturnType<typeof createClient>, requestId: unknown) {
  if (typeof requestId !== "string" || !/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(requestId)) {
    return json({ error: "A valid request_id is required." }, 400);
  }
  const token = request.headers.get("Authorization")?.replace(/^Bearer\s+/i, "") ?? "";
  const { data: { user } } = token ? await admin.auth.getUser(token) : { data: { user: null } };
  if (!user?.email) return json({ error: "Authentication is required." }, 401);
  const [{ data: loginRequest }, { data: profile }] = await Promise.all([
    admin.from("login_requests").select("status,resolved_at,ip,user_agent").eq("id", requestId).eq("user_id", user.id).maybeSingle(),
    admin.from("profiles").select("role,status,full_name").eq("id", user.id).maybeSingle(),
  ]);
  const resolvedAt = loginRequest?.resolved_at ? Date.parse(loginRequest.resolved_at) : NaN;
  if (loginRequest?.status !== "approved" || !(Date.now() - resolvedAt < 120_000) || profile?.role !== "client" || profile.status !== "active") {
    return json({ sent: false });
  }
  notifyClientLogin({ email: user.email.toLowerCase(), fullName: profile.full_name ?? null, ip: loginRequest.ip ? String(loginRequest.ip) : null, userAgent: loginRequest.user_agent ?? null });
  structuredLog("info", "login_device_approved_notified", { userId: user.id });
  return json({ sent: true });
}

function structuredLog(level: "info" | "warn" | "error", action: string, extra?: Record<string, unknown>) {
  const entry = { timestamp: new Date().toISOString(), level, action, ...extra };
  const output = JSON.stringify(entry);
  if (level === "error") console.error(output);
  else console.log(output);
}

Deno.serve(async (request) => {
  if (request.method === "OPTIONS") return new Response(null, { status: 200, headers: cors });
  if (request.method !== "POST") return json({ error: "Method not allowed." }, 405);
  const contentLength = Number(request.headers.get("content-length") ?? 0);
  if (contentLength > 4096) return json({ error: "Request body is too large." }, 413);

  const supabaseUrl = Deno.env.get("SUPABASE_URL")!;
  const admin = createClient(supabaseUrl, Deno.env.get("SUPABASE_SERVICE_ROLE_KEY")!, {
    auth: { autoRefreshToken: false, persistSession: false },
  });
  const passwordVerifier = createClient(supabaseUrl, Deno.env.get("SUPABASE_ANON_KEY")!, {
    auth: { autoRefreshToken: false, persistSession: false },
  });

  const loginStart = Date.now();
  try {
    const body = await request.json();
    if (body?.action === "device_approved") return await notifyDeviceApprovedLogin(request, admin, body.request_id);
    const { email, password, device_fingerprint } = body;
    const normalizedEmail = String(email ?? "").trim().toLowerCase();
    const suppliedPassword = typeof password === "string" ? password : "";
    const fingerprint = typeof device_fingerprint === "string" ? device_fingerprint.trim().slice(0, 500) : "";

    if (
      !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(normalizedEmail) ||
      normalizedEmail.length > 320 ||
      suppliedPassword.length < 1 ||
      suppliedPassword.length > 1024
    ) {
      return json({ code: "invalid_credentials", error: "The email address or password is incorrect.", attempts_remaining: MAX_FAILED_ATTEMPTS }, 401);
    }

    const authLookup = await admin.rpc("find_auth_user_id_by_email", { p_email: normalizedEmail });
    const authUserId = typeof authLookup.data === "string" ? authLookup.data : null;
    const ip = request.headers.get("x-forwarded-for")?.split(",")[0]?.trim() ?? request.headers.get("x-real-ip") ?? null;
    const userAgent = request.headers.get("user-agent") ?? null;

    if (authLookup.error) throw authLookup.error;
    if (!authUserId) {
      return json({ code: "invalid_credentials", error: "The email address or password is incorrect.", attempts_remaining: MAX_FAILED_ATTEMPTS }, 401);
    }

    const { data: profile } = await admin
      .from("profiles")
      .select("id,role,status,failed_login_attempts,max_devices,client_id,full_name")
      .eq("id", authUserId)
      .single();
    const isAdministrator = profile?.role === "administrator";

    switch (profile?.status) {
      case "locked":
        if (!isAdministrator) {
          structuredLog("warn", "login_blocked", { userId: authUserId, reason: "account_locked", durationMs: Date.now() - loginStart });
          return json({ code: "account_locked", error: "This account is locked after five failed attempts. Use Forgot Password to reset it or contact an administrator.", attempts_remaining: 0 }, 423);
        }
        break;
      case "pending":
        structuredLog("warn", "login_blocked", { userId: authUserId, reason: "account_pending", durationMs: Date.now() - loginStart });
        return json({ code: "account_pending", error: "Your account is still awaiting administrator approval." }, 403);
      case "suspended":
        structuredLog("warn", "login_blocked", { userId: authUserId, reason: "account_suspended", durationMs: Date.now() - loginStart });
        return json({ code: "account_suspended", error: "Your account has been suspended. Please contact support." }, 403);
      case "deactivated":
        return json({ code: "account_deactivated", error: "This account is deactivated. Contact an administrator." }, 403);
      case "deleted":
        return json({ code: "account_unavailable", error: "This account cannot log in. Please contact support." }, 403);
      case "active":
        break;
      default:
        return json({ code: "account_unavailable", error: "This account cannot log in. Please contact support." }, 403);
    }

    // ── Verify password ────────────────────────────────────────────────────────
    const result = await passwordVerifier.auth.signInWithPassword({
      email: normalizedEmail,
      password: suppliedPassword,
    });

    if (result.error) {
      const attempts = (profile?.failed_login_attempts ?? 0) + 1;
      const shouldLock = !isAdministrator && attempts >= MAX_FAILED_ATTEMPTS;
      const remaining = isAdministrator ? null : Math.max(0, MAX_FAILED_ATTEMPTS - attempts);
      await admin.from("profiles").update({
        failed_login_attempts: isAdministrator ? attempts : Math.min(attempts, MAX_FAILED_ATTEMPTS),
        locked_at: shouldLock ? new Date().toISOString() : null,
        status: shouldLock ? "locked" : profile?.status,
        last_login_ip: ip,
      }).eq("id", authUserId);
      structuredLog("warn", "login_password_failed", { userId: authUserId, attempts, locked: shouldLock, durationMs: Date.now() - loginStart });
      return json({
        code: shouldLock ? "account_locked" : "invalid_credentials",
        error: shouldLock
          ? "This account is locked after five failed attempts. Use Forgot Password to reset it or contact an administrator."
          : "The email address or password is incorrect.",
        attempts_remaining: remaining,
      }, shouldLock ? 423 : 401);
    }

    // Task REG: an account created by the Existing Client registration has no usable password until the client accepts
    // the set-password invitation (app_metadata is service-role only). Checked after the password so the state is not
    // revealed to someone who does not know a password.
    if (result.data.user?.app_metadata?.password_setup_required === true) {
      if (result.data.session) await admin.auth.admin.signOut(result.data.session.access_token);
      structuredLog("warn", "login_blocked", { userId: authUserId, reason: "password_setup_required", durationMs: Date.now() - loginStart });
      return json({ code: "password_setup_required", error: "Create your password with the invitation email from your administrator, then sign in." }, 403);
    }

    // Password correct — reset failure counters
    await admin.from("profiles").update({
      failed_login_attempts: 0,
      locked_at: null,
      last_login_at: new Date().toISOString(),
      last_login_ip: ip,
    }).eq("id", authUserId);

    // ── Device limit check ─────────────────────────────────────────────────────
    const maxDevices: number = profile?.max_devices ?? 1;
    const parsedUA = parseUserAgent(userAgent);

    // Count active devices (excluding the current fingerprint if already registered)
    const { count: activeCount } = await admin
      .from("devices")
      .select("id", { count: "exact", head: true })
      .eq("user_id", authUserId)
      .eq("status", "active");

    const fingerprintExists = fingerprint
      ? (await admin.from("devices").select("id", { count: "exact", head: true }).eq("user_id", authUserId).eq("device_id", fingerprint).eq("status", "active")).count ?? 0
      : 0;

    const foreignActiveCount = (activeCount ?? 0) - Number(fingerprintExists > 0);

    if (foreignActiveCount < maxDevices || isAdministrator) {
      // Under limit — register / refresh this device and create a device_session
      let deviceRow: { id: string } | null = null;
      if (fingerprint) {
        const { data: upserted } = await admin.from("devices").upsert(
          {
            user_id: authUserId,
            tenant_id: profile?.client_id ?? null,
            device_id: fingerprint,
            user_agent: userAgent,
            ip,
            device_name: parsedUA.device_name,
            device_type: parsedUA.device_type,
            browser: parsedUA.browser,
            operating_system: parsedUA.operating_system,
            status: "active",
            last_seen_at: new Date().toISOString(),
          },
          { onConflict: "user_id,device_id", ignoreDuplicates: false },
        ).select("id").single();
        deviceRow = upserted;
      }

      // Create a device_session linking this device to the auth session
      if (deviceRow) {
        await admin.from("device_sessions").insert({
          device_id: deviceRow.id,
          user_id: authUserId,
          auth_session_id: null, // set later by the client via set-device-cookie
          status: "active",
          last_active_at: new Date().toISOString(),
        });
      }

      // Sign out the pending passwordVerifier session so it doesn't linger
      if (result.data.session) {
        await admin.auth.admin.signOut(result.data.session.access_token);
      }

      structuredLog("info", "login_success", { userId: authUserId, fingerprint: fingerprint.slice(0, 8), durationMs: Date.now() - loginStart });
      if (profile?.role === "client") notifyClientLogin({ email: normalizedEmail, fullName: profile.full_name ?? null, ip, userAgent });
      return json({ ok: true, email: normalizedEmail });
    }

    // ── Over limit — apply per-limit policy ───────────────────────────────────

    // Max 2: hard deny — no approval flow
    if (maxDevices === 2) {
      if (result.data.session) {
        await admin.auth.admin.signOut(result.data.session.access_token);
      }
      return json({
        denied: true,
        code: "device_limit_hard",
        error: "You have reached your maximum device limit. Please log out from an existing device or contact an administrator.",
      }, 403);
    }

    // Max 1 or Max 3+: approval flow
    // Recovery: if no other active device can approve, allow direct login
    const { count: otherActiveCount } = await admin
      .from("devices")
      .select("id", { count: "exact", head: true })
      .eq("user_id", authUserId)
      .eq("status", "active")
      .neq("device_id", fingerprint || "__none__");

    if ((otherActiveCount ?? 0) === 0) {
      // No active device to approve — allow direct login (recovery path)
      let deviceRow: { id: string } | null = null;
      if (fingerprint) {
        const { data: upserted } = await admin.from("devices").upsert(
          {
            user_id: authUserId,
            tenant_id: profile?.client_id ?? null,
            device_id: fingerprint,
            user_agent: userAgent,
            ip,
            device_name: parsedUA.device_name,
            device_type: parsedUA.device_type,
            browser: parsedUA.browser,
            operating_system: parsedUA.operating_system,
            status: "active",
            last_seen_at: new Date().toISOString(),
          },
          { onConflict: "user_id,device_id", ignoreDuplicates: false },
        ).select("id").single();
        deviceRow = upserted;
      }
      if (deviceRow) {
        await admin.from("device_sessions").insert({
          device_id: deviceRow.id,
          user_id: authUserId,
          status: "active",
          last_active_at: new Date().toISOString(),
        });
      }
      if (result.data.session) {
        await admin.auth.admin.signOut(result.data.session.access_token);
      }
      structuredLog("info", "login_recovery_success", { userId: authUserId, reason: "no_active_approver", durationMs: Date.now() - loginStart });
      if (profile?.role === "client") notifyClientLogin({ email: normalizedEmail, fullName: profile.full_name ?? null, ip, userAgent });
      return json({ ok: true, email: normalizedEmail });
    }

    // Reuse an existing pending request for the same fingerprint (idempotent)
    const existingRequest = fingerprint
      ? await admin
          .from("login_requests")
          .select("id")
          .eq("user_id", authUserId)
          .eq("device_fingerprint", fingerprint)
          .eq("status", "pending")
          .gte("expires_at", new Date().toISOString())
          .maybeSingle()
      : { data: null };

    if (existingRequest.data) {
      // Sign out the duplicate passwordVerifier session
      if (result.data.session) {
        await admin.auth.admin.signOut(result.data.session.access_token);
      }
      return json({ waiting: true, request_id: existingRequest.data.id });
    }

    // Store the session tokens so we can hand them to the new device on approval
    const { data: loginReq } = await admin.from("login_requests").insert({
      user_id: authUserId,
      device_fingerprint: fingerprint || "unknown",
      user_agent: userAgent,
      ip,
      status: "pending",
      session_access_token: result.data.session?.access_token ?? null,
      session_refresh_token: result.data.session?.refresh_token ?? null,
    }).select("id").single();

    if (!loginReq) throw new Error("Failed to create login request.");

    // Broadcast to the user's private Realtime channel so the existing device sees it
    try {
      const channel = admin.channel(`user-${authUserId}`);
      await channel.send({
        type: "broadcast",
        event: "login_request",
        payload: {
          request_id: loginReq.id,
          user_agent: userAgent,
          ip,
          device_name: parsedUA.device_name,
          device_type: parsedUA.device_type,
          browser: parsedUA.browser,
          operating_system: parsedUA.operating_system,
          created_at: new Date().toISOString(),
        },
      });
      await admin.removeChannel(channel);
    } catch {
      // Non-fatal — the existing device will still see it via polling
    }

    return json({ waiting: true, request_id: loginReq.id });
  } catch (cause) {
    const msg = cause instanceof Error ? cause.message : "Unknown error";
    structuredLog("error", "login_error", { error: msg, durationMs: Date.now() - loginStart });
    return json({ error: msg || "Unable to complete login verification." }, 500);
  }
});

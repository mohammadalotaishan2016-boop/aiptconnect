import { clientPermissionResponse } from '../_shared/client-permissions.ts';
import { createClient } from "npm:@supabase/supabase-js@2";
import { HeadObjectCommand, GetObjectCommand, PutObjectCommand } from "https://esm.sh/@aws-sdk/client-s3@3.637.0?target=deno&bundle";
import { getSignedUrl } from "https://esm.sh/@aws-sdk/s3-request-presigner@3.637.0?target=deno&bundle";
// S3 is created only when a logo is read or written (a module-level client crashed every request when AWS is not set).
import { bucket, getS3 } from '../_shared/document-storage.ts';

const cors = { "Access-Control-Allow-Origin": "*", "Access-Control-Allow-Headers": "authorization, apikey, content-type, x-client-info", "Access-Control-Allow-Methods": "GET, POST, PUT, OPTIONS" };
const json = (body: unknown, status = 200) => new Response(JSON.stringify(body), { status, headers: { ...cors, "Content-Type": "application/json" } });
const LOGO_UNAVAILABLE = 'Logo upload is not available right now. Please try again later.';

/** Same limits as the account page (frontend/app/account/page.tsx) and frontend/src/lib/logo-upload.ts. */
const LIMITS = { full_name: { min: 2, max: 120 }, company_name: { min: 2, max: 255 }, address: { min: 3, max: 2000 } } as const;
/** Logo: PNG, JPG or WEBP, at most 2 MB (user decision, 2026-12-22). */
const LOGO_TYPES = ['image/png', 'image/jpeg', 'image/webp'];
const MAX_LOGO_BYTES = 2 * 1024 * 1024;
const LOGO_RULE = 'Choose a PNG, JPG, or WEBP logo up to 2 MB.';
const UNAVAILABLE = 'Unable to update your account right now. Please try again.';

/** An error whose message is safe and useful to show to the user (anything else is logged and replaced). */
class UserError extends Error {
  constructor(message: string, readonly status = 400) { super(message); }
}

/** Short-lived link to a stored logo; null when storage is not available (the profile still loads and saves). */
async function signedLogo(logo: string | null) {
  if (!logo?.startsWith("logo_company/")) return logo;
  try {
    return await getSignedUrl(getS3(), new GetObjectCommand({ Bucket: bucket, Key: logo }), { expiresIn: 3600 });
  } catch (cause) {
    console.error('account_logo_link_failed', cause instanceof Error ? cause.message : cause);
    return null;
  }
}

/** S3 client for a logo write; a missing storage configuration becomes a friendly message. */
function logoStorage() {
  try { return getS3(); } catch { throw new UserError(LOGO_UNAVAILABLE, 503); }
}

/** Legacy inline logo (data URL) from older pages. */
async function uploadLogo(value: unknown, userId: string, oldKey: string | null) {
  if (typeof value !== "string" || !value.startsWith("data:image/")) return oldKey;
  const match = value.match(/^data:(image\/(?:png|jpeg|webp));base64,([A-Za-z0-9+/=]+)$/);
  if (!match) throw new UserError(LOGO_RULE);
  const extension = match[1] === "image/jpeg" ? "jpg" : match[1].split("/")[1];
  const bytes = Uint8Array.from(atob(match[2]), (character) => character.charCodeAt(0));
  if (bytes.length > MAX_LOGO_BYTES) throw new UserError(LOGO_RULE);
  const key = `logo_company/${userId}-${crypto.randomUUID()}.${extension}`;
  await logoStorage().send(new PutObjectCommand({ Bucket: bucket, Key: key, Body: bytes, ContentType: match[1] }));
  return key;
}

/** Field errors for one value (trimmed): required / too short / too long. */
function lengthError(value: string, field: keyof typeof LIMITS, label: string): string | null {
  const { min, max } = LIMITS[field];
  if (!value) return `Enter your ${label}.`;
  if (value.length < min) return `${label[0].toUpperCase()}${label.slice(1)} must be at least ${min} characters.`;
  if (value.length > max) return `${label[0].toUpperCase()}${label.slice(1)} must be at most ${max} characters.`;
  return null;
}

Deno.serve(async (request) => {
  if (request.method === "OPTIONS") return new Response(null, { status: 200, headers: cors });
  const token = request.headers.get("Authorization")?.replace(/^Bearer\s+/i, "");
  const db = createClient(Deno.env.get("SUPABASE_URL")!, Deno.env.get("SUPABASE_SERVICE_ROLE_KEY")!);
  const { data: { user } } = token ? await db.auth.getUser(token) : { data: { user: null } };
  if (!user) return json({ error: "Authentication is required." }, 401);
  try {
    const accountProfile = await db.from('profiles').select('role').eq('id', user.id).maybeSingle();
    if (accountProfile.error) throw accountProfile.error;
    const isClient = accountProfile.data?.role === 'client';
    if (isClient) {
      const denied = await clientPermissionResponse(db, user.id, 'settings', request.method === 'GET' ? 'view' : 'update', cors);
      if (denied) return denied;
    }

    if (request.method === "POST") {
      const body = await request.json().catch(() => ({}));
      if (body.action !== 'logo-upload' || !LOGO_TYPES.includes(body.content_type) || !Number.isSafeInteger(body.size) || body.size < 1 || body.size > MAX_LOGO_BYTES) {
        return json({ error: LOGO_RULE, fields: { logo: LOGO_RULE } }, 400);
      }
      const extension = body.content_type === 'image/jpeg' ? 'jpg' : body.content_type.split('/')[1];
      const key = 'logo_company/' + user.id + '/' + crypto.randomUUID() + '.' + extension;
      const url = await getSignedUrl(logoStorage(), new PutObjectCommand({ Bucket: bucket, Key: key, ContentType: body.content_type, ContentLength: body.size }), { expiresIn: 3600 });
      return json({ key, url });
    }

    if (request.method === "GET") {
      const { data, error } = await db.from("profiles").select("full_name,company_name,address,logo_url").eq("id", user.id).single();
      if (error) throw error;
      // company_editable: clients see their company read-only; administrators change it (user decision, 2026-12-22).
      return json({ email: user.email ?? "", ...data, logo_url: await signedLogo(data.logo_url), company_editable: !isClient });
    }

    if (request.method === "PUT") {
      const body = await request.json().catch(() => ({}));
      const { data: current, error: profileError } = await db.from("profiles").select("logo_url,company_name").eq("id", user.id).single();
      if (profileError) throw profileError;

      const fullName = String(body.full_name ?? '').trim();
      // Clients cannot change the company name: the saved one is kept whatever is sent.
      const companyName = isClient ? (current?.company_name ?? '') : String(body.company_name ?? '').trim();
      const address = String(body.address ?? '').trim();
      const fields: Record<string, string> = {};
      const nameError = lengthError(fullName, 'full_name', 'full name');
      if (nameError) fields.full_name = nameError;
      // Staff: company name is optional (user decision, 2026-12-22); when given it must fit the limits.
      if (!isClient && companyName) {
        const companyError = lengthError(companyName, 'company_name', 'company name');
        if (companyError) fields.company_name = companyError;
      }
      const addressError = lengthError(address, 'address', 'address');
      if (addressError) fields.address = addressError;
      if (Object.keys(fields).length) return json({ code: 'validation_error', error: Object.values(fields)[0], fields }, 422);

      let logo_url = current?.logo_url ?? null;
      if (body.logo_key !== undefined) {
        if (typeof body.logo_key !== 'string' || !body.logo_key.startsWith('logo_company/' + user.id + '/') || !/^logo_company\/[^/]+\/[a-f0-9-]+\.(png|jpg|webp)$/.test(body.logo_key)) {
          return json({ error: 'Invalid logo ownership.' }, 403);
        }
        const object = await logoStorage().send(new HeadObjectCommand({ Bucket: bucket, Key: body.logo_key }));
        if (!object.ContentLength || object.ContentLength > MAX_LOGO_BYTES || !LOGO_TYPES.includes(object.ContentType ?? '')) {
          return json({ error: LOGO_RULE, fields: { logo: LOGO_RULE } }, 400);
        }
        logo_url = body.logo_key;
      } else {
        logo_url = await uploadLogo(body.logo_url, user.id, logo_url);
      }

      // profiles.company_name is NOT NULL: "no company" (staff) is stored as an empty string.
      const updates = { full_name: fullName, company_name: companyName, address, logo_url };
      const { data, error } = await db.from("profiles").update(updates).eq("id", user.id).select("full_name,company_name,address,logo_url").single();
      if (error) throw error;
      await db.auth.admin.updateUserById(user.id, { user_metadata: { ...user.user_metadata, full_name: updates.full_name, company_name: updates.company_name } });
      return json({ email: user.email ?? "", ...data, logo_url: await signedLogo(data.logo_url), company_editable: !isClient });
    }
    return json({ error: "Method not allowed." }, 405);
  } catch (cause) {
    if (cause instanceof UserError) return json({ error: cause.message }, cause.status);
    // Database / storage details stay in the log; the user gets a friendly message.
    console.error('account_failed', cause instanceof Error ? cause.message : cause);
    return json({ error: UNAVAILABLE }, 500);
  }
});

import { fetchSupabaseFunction } from './supabase/browser';

/** Logo: PNG, JPG or WEBP, at most 2 MB (same limit as the `account` Edge Function; user decision 2026-12-22). */
export const MAX_LOGO_BYTES = 2 * 1024 * 1024;
export const LOGO_TYPES = ['image/png', 'image/jpeg', 'image/webp'];
export const LOGO_RULE = 'Choose a PNG, JPG, or WEBP logo up to 2 MB.';

/** A logo problem whose message is safe to show (network failures are thrown as ordinary errors). */
export class LogoUploadError extends Error {}

export function validateLogo(file: File) {
  if (!LOGO_TYPES.includes(file.type) || !file.size || file.size > MAX_LOGO_BYTES) throw new LogoUploadError(LOGO_RULE);
}

export async function uploadCompanyLogo(file: File, token: string): Promise<string> {
  validateLogo(file);
  const response = await fetchSupabaseFunction('account', { method: 'POST', headers: { Authorization: 'Bearer ' + token, 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'logo-upload', content_type: file.type, size: file.size }) });
  const body = await response.json().catch(() => ({}));
  if (!response.ok) throw new LogoUploadError(typeof body.error === 'string' && body.error ? body.error : 'Unable to prepare the logo upload. Please try again.');
  const uploaded = await fetch(body.url, { method: 'PUT', headers: { 'Content-Type': file.type }, body: file });
  if (!uploaded.ok) throw new LogoUploadError('The logo could not be uploaded. Please try again.');
  return body.key;
}

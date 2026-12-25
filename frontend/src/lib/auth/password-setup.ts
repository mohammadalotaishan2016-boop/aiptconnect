// Task REG: accounts created by the Existing Client registration have no usable password until the client accepts the
// set-password invitation (/invite). The server marks them with app_metadata.password_setup_required = true
// (app_metadata is writable only with the service role) and invite-user accept clears it. Until then the app treats the
// account as not signed in, even if a session was obtained directly from Supabase Auth (magic link / recovery link).
// Same message as the login Edge Function (backend/supabase/functions/login).

export const PASSWORD_SETUP_MESSAGE = 'Create your password with the invitation email from your administrator, then sign in.';

export function awaitingPasswordSetup(user: { app_metadata?: Record<string, unknown> } | null | undefined): boolean {
  return user?.app_metadata?.password_setup_required === true;
}

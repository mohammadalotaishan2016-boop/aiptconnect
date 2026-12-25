// L5a: forgot-password must never answer "code sent" when the reset email was not sent.
import { beforeEach, describe, expect, it, vi } from 'vitest';

const signInWithOtp = vi.fn();
vi.mock('@supabase/supabase-js', () => ({ createClient: () => ({ auth: { signInWithOtp } }) }));
vi.mock('../supabase/public-config', () => ({ getPublicSupabaseConfig: () => ({ url: 'http://127.0.0.1:54321', key: 'test' }) }));
vi.mock('../supabase/server', () => ({ createAdminClient: vi.fn() }));
vi.mock('./laravel-session', () => ({ clientLoginAuthority: () => 'supabase' }));

const { sendRecoveryOtp } = await import('./password-recovery');

describe('sendRecoveryOtp', () => {
  beforeEach(() => {
    signInWithOtp.mockReset();
    vi.spyOn(console, 'error').mockImplementation(() => undefined);
    vi.spyOn(console, 'warn').mockImplementation(() => undefined);
  });

  it('resolves when Supabase sent the code', async () => {
    signInWithOtp.mockResolvedValue({ error: null });
    await expect(sendRecoveryOtp('a@example.com')).resolves.toBeUndefined();
    expect(signInWithOtp).toHaveBeenCalledWith({ email: 'a@example.com', options: { shouldCreateUser: false } });
  });

  it('resolves during the per-address resend wait (a valid code was sent moments ago)', async () => {
    signInWithOtp.mockResolvedValue({ error: { status: 429, code: 'over_email_send_rate_limit', message: 'For security purposes, you can only request this after 42 seconds.' } });
    await expect(sendRecoveryOtp('a@example.com')).resolves.toBeUndefined();
  });

  it('throws when the email could not be sent (SMTP failure)', async () => {
    signInWithOtp.mockResolvedValue({ error: { status: 500, code: 'unexpected_failure', message: 'Error sending magic link email' } });
    await expect(sendRecoveryOtp('a@example.com')).rejects.toThrow('recovery_otp_not_sent');
  });

  it('throws when the project email limit is reached (no email sent)', async () => {
    signInWithOtp.mockResolvedValue({ error: { status: 429, code: 'over_email_send_rate_limit', message: 'email rate limit exceeded' } });
    await expect(sendRecoveryOtp('a@example.com')).rejects.toThrow('recovery_otp_not_sent');
  });
});

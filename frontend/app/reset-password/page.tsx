'use client';

import Link from 'next/link';
import { AuthCard } from '../../src/components/AuthCard';
import { FormEvent, useEffect, useRef, useState } from 'react';
import { useRouter } from 'next/navigation';

const validEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

/** Client portal password reset with the code from Laravel's reset email (POST /api/auth/reset-password). */
export default function ResetPasswordPage() {
  const router = useRouter();
  const pending = useRef(false);
  const [email, setEmail] = useState('');
  const [code, setCode] = useState('');
  const [password, setPassword] = useState('');
  const [confirmation, setConfirmation] = useState('');
  const [shown, setShown] = useState(false);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    const fromLink = params.get('email');
    const remembered = window.sessionStorage.getItem('aipt-password-reset-email');
    if (fromLink || remembered) setEmail(fromLink || remembered || '');
    if (params.get('token')) setCode(params.get('token') || '');
  }, []);

  const submit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (pending.current) return;
    setError('');

    const normalized = email.trim().toLowerCase();
    if (!validEmail.test(normalized)) { setError('Enter a valid email address.'); return; }
    if (!code.trim()) { setError('Enter the reset code from the email.'); return; }
    if (password.length < 8) { setError('Password must be at least 8 characters.'); return; }
    if (password !== confirmation) { setError('The passwords do not match.'); return; }

    pending.current = true;
    setBusy(true);
    try {
      const response = await fetch('/api/auth/reset-password', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email: normalized, token: code.trim(), password, password_confirmation: confirmation }),
      });
      const body = await response.json().catch(() => ({}));
      if (!response.ok || !body.ok) {
        setError(body.error || 'Unable to reset your password right now. Please try again.');
        return;
      }
      window.sessionStorage.removeItem('aipt-password-reset-email');
      window.sessionStorage.setItem('aipt-auth-message', 'Password reset successfully. Log in with your new password.');
      router.replace('/login');
    } catch {
      setError('Unable to reset your password right now. Please try again.');
    } finally {
      pending.current = false;
      setBusy(false);
    }
  };

  return (
    <main className="auth-page auth-centered">
      <AuthCard>
        <form className="login-form simple-auth" onSubmit={submit} noValidate>
          <header>
            <h1>Reset Password</h1>
            <p>If an account uses this email, we sent it a reset code. Enter the code and choose a new password.</p>
          </header>

          <label htmlFor="rp-email">Email Address <em>*</em></label>
          <div className="field">
            <span className="field-icon">✉</span>
            <input id="rp-email" value={email} onChange={(event) => setEmail(event.target.value)} placeholder="Enter your email" type="email" autoComplete="email" />
          </div>

          <label htmlFor="rp-code">Reset Code <em>*</em></label>
          <div className="field">
            <input id="rp-code" value={code} onChange={(event) => setCode(event.target.value)} placeholder="Paste the code from the email" autoComplete="one-time-code" autoCapitalize="none" spellCheck={false} />
          </div>

          <label htmlFor="rp-password">New Password <em>*</em></label>
          <div className="field">
            <input id="rp-password" value={password} onChange={(event) => setPassword(event.target.value)} placeholder="At least 8 characters" type={shown ? 'text' : 'password'} autoComplete="new-password" />
            <button type="button" className="eye" onClick={() => setShown((value) => !value)}>{shown ? 'Hide' : 'Show'}</button>
          </div>

          <label htmlFor="rp-confirm">Confirm New Password <em>*</em></label>
          <div className="field">
            <input id="rp-confirm" value={confirmation} onChange={(event) => setConfirmation(event.target.value)} placeholder="Repeat the new password" type={shown ? 'text' : 'password'} autoComplete="new-password" />
          </div>

          {error && <p className="trouble" role="alert">{error}</p>}

          <button className="primary-button" type="submit" disabled={busy}>
            {busy ? 'Resetting…' : 'Reset password'}
          </button>

          <p className="access">
            <Link href="/forgot-password">Send a new code</Link> · <Link href="/login">Back to Login</Link>
          </p>
        </form>
      </AuthCard>
    </main>
  );
}

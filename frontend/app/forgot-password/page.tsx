'use client';

import Link from 'next/link';
import { AuthCard } from '../../src/components/AuthCard';
import { FormEvent, useRef, useState } from 'react';
import { useRouter } from 'next/navigation';

const validEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

export default function ForgotPasswordPage() {
  const router = useRouter();
  const pending = useRef(false);
  const [email, setEmail] = useState('');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  const submit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (pending.current) return;
    setError('');

    if (!validEmail.test(email.trim().toLowerCase())) {
      setError('Enter a valid email address.');
      return;
    }

    const normalized = email.trim().toLowerCase();
    pending.current = true;
    setBusy(true);
    try {
      // The server sends the right code for the account (staff: Supabase Email OTP, clients: Laravel reset code)
      // and answers the same for every email; the next step is always /reset-password.
      const response = await fetch('/api/auth/forgot-password', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email: normalized }),
      });
      const body = await response.json().catch(() => ({}));
      if (!response.ok) {
        setError(body.error || 'Unable to send a verification code right now. Please try again.');
        return;
      }
      window.sessionStorage.setItem('aipt-password-reset-email', normalized);
      router.push('/reset-password');
    } catch {
      setError('Unable to send a verification code right now. Please try again.');
    } finally {
      pending.current = false;
      setBusy(false);
    }
  };

  return (
    <main className="auth-page auth-centered">
      <AuthCard>
        <form className="login-form simple-auth" onSubmit={submit}>
          <header>
            <h1>Forgot Password</h1>
            <p>Enter your email and we will send you a verification code.</p>
          </header>

          <label htmlFor="fp-email">Email Address <em>*</em></label>
          <div className="field">
            <span className="field-icon">✉</span>
            <input
              id="fp-email"
              value={email}
              onChange={(event) => setEmail(event.target.value)}
              placeholder="Enter your email"
              type="email"
              autoComplete="email"
              autoFocus
            />
          </div>

          {error && <p className="trouble" role="alert">{error}</p>}

          <button className="primary-button" type="submit" disabled={busy}>
            {busy ? 'Sending code…' : 'Send verification code'}
          </button>

          <p className="access">
            <Link href="/login">Back to Login</Link>
          </p>
        </form>
      </AuthCard>
    </main>
  );
}

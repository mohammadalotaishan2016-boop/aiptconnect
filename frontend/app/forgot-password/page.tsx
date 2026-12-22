'use client';

import Link from 'next/link';
import { AuthCard } from '../../src/components/AuthCard';
import { EmailIcon, FieldError, type FieldMessage } from '../../src/components/AuthFieldParts';
import { FormEvent, useRef, useState } from 'react';
import { useRouter } from 'next/navigation';

const validEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
/** Same limit as /api/auth/forgot-password. */
const EMAIL_MAX = 255;
const EMAIL_HINT = 'Enter your email (e.g., name@domain.com).';
const SEND_FAILED = 'Unable to send a verification code right now. Please try again.';

/** The email field's error, or null when it is valid. */
function emailFieldError(value: string): FieldMessage | null {
  const email = value.trim();
  if (!email) return ['Email is required.', EMAIL_HINT];
  if (email.length > EMAIL_MAX) return [`Email must be at most ${EMAIL_MAX} characters.`, EMAIL_HINT];
  return validEmail.test(email.toLowerCase()) ? null : ['Enter a valid email address.', EMAIL_HINT];
}

export default function ForgotPasswordPage() {
  const router = useRouter();
  const pending = useRef(false);
  const emailInput = useRef<HTMLInputElement>(null);
  const [email, setEmail] = useState('');
  const [submitted, setSubmitted] = useState(false);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  // Shown after the first submit and updated as the user types.
  const emailError = submitted ? emailFieldError(email) : null;

  const submit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (pending.current) return;
    setSubmitted(true);
    setError('');

    if (emailFieldError(email)) {
      emailInput.current?.focus();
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
        setError(typeof body.error === 'string' && body.error ? body.error : SEND_FAILED);
        return;
      }
      // The reset page pre-fills the email from here; when storage is blocked it asks for the email instead.
      try {
        window.sessionStorage.setItem('aipt-password-reset-email', normalized);
      } catch {
        // Storage blocked (some private windows): continue without it.
      }
      router.push('/reset-password');
    } catch {
      setError(SEND_FAILED);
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
            <h1>Forgot Password</h1>
            <p>Enter your email and we will send you a verification code.</p>
          </header>

          <label htmlFor="fp-email">Email Address <em>*</em></label>
          <div className={`field ${emailError ? 'invalid' : ''}`}>
            <EmailIcon />
            <input
              id="fp-email"
              ref={emailInput}
              value={email}
              onChange={(event) => setEmail(event.target.value)}
              placeholder="Enter your email"
              type="email"
              autoComplete="email"
              autoCapitalize="none"
              spellCheck={false}
              aria-invalid={emailError ? true : undefined}
              aria-describedby={emailError ? 'fp-email-error' : undefined}
              autoFocus
            />
          </div>
          {emailError && <FieldError id="fp-email-error" message={emailError} />}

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

'use client';

import Link from 'next/link';
import { AuthCard } from '../../src/components/AuthCard';
import { EmailIcon, FieldError, type FieldMessage } from '../../src/components/AuthFieldParts';
import { ChangeEvent, FormEvent, useEffect, useRef, useState } from 'react';
import { useRouter } from 'next/navigation';
import { PASSWORD_RULES, PASSWORD_RULES_MESSAGE, passwordRuleChecks } from '../../src/lib/auth/password-rules';
import { safeSessionStorage as storage } from '../../src/lib/safe-storage';

const validEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
/** Same limit as /api/auth/reset-password (email, code) and the password rules (password). */
const FIELD_MAX = 255;
const RESET_EMAIL_KEY = 'aipt-password-reset-email';
const RESET_FAILED = 'Unable to reset your password right now. Please try again.';

type FieldKey = 'email' | 'code' | 'password' | 'confirmation';
type FieldErrors = Partial<Record<FieldKey, FieldMessage>>;
type Values = Record<FieldKey, string>;

/** Field order: the cursor goes to the first one with an error. */
const FIELD_ORDER: readonly FieldKey[] = ['email', 'code', 'password', 'confirmation'];

const HINTS: Record<FieldKey, string> = {
  email: 'Enter your email (e.g., name@domain.com).',
  code: 'Paste the code exactly as it appears in the email.',
  password: 'Check the password rules below.',
  confirmation: 'Type the same new password in both boxes.',
};

/** /api/auth/reset-password `fields` keys (also Laravel's) -> this form's fields. */
const SERVER_FIELDS: Record<string, FieldKey> = { email: 'email', token: 'code', password: 'password', password_confirmation: 'confirmation' };

const tooLong = (key: FieldKey, what: string): FieldMessage => [`${what} must be at most ${FIELD_MAX} characters.`, HINTS[key]];

/** Every field's error at once (empty when the form is valid). */
function validate({ email, code, password, confirmation }: Values): FieldErrors {
  const errors: FieldErrors = {};
  const mail = email.trim().toLowerCase();
  if (!mail) errors.email = ['Email is required.', HINTS.email];
  else if (mail.length > FIELD_MAX) errors.email = tooLong('email', 'Email');
  else if (!validEmail.test(mail)) errors.email = ['Enter a valid email address.', HINTS.email];

  const token = code.trim();
  if (!token) errors.code = ['Enter the verification code from the email.', HINTS.code];
  else if (token.length > FIELD_MAX) errors.code = tooLong('code', 'The code');

  if (!password) errors.password = ['Enter a new password.', PASSWORD_RULES_MESSAGE];
  else if (password.length > FIELD_MAX) errors.password = tooLong('password', 'The password');
  else if (!passwordRuleChecks(password).every(Boolean)) errors.password = [PASSWORD_RULES_MESSAGE, HINTS.password];

  if (!confirmation) errors.confirmation = ['Confirm your new password.', HINTS.confirmation];
  else if (password !== confirmation) errors.confirmation = ['The passwords do not match.', HINTS.confirmation];
  return errors;
}

/** Password reset for every account type with the code from the email (POST /api/auth/reset-password). */
export default function ResetPasswordPage() {
  const router = useRouter();
  const pending = useRef(false);
  const inputs = useRef<Partial<Record<FieldKey, HTMLInputElement | null>>>({});
  const [values, setValues] = useState<Values>({ email: '', code: '', password: '', confirmation: '' });
  const [shown, setShown] = useState(false);
  const [submitted, setSubmitted] = useState(false);
  const [serverErrors, setServerErrors] = useState<FieldErrors>({});
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    const email = params.get('email') || storage.get(RESET_EMAIL_KEY) || '';
    const code = params.get('token') || '';
    if (email || code) setValues((current) => ({ ...current, email: email || current.email, code: code || current.code }));
  }, []);

  // Shown after the first submit and updated as the user types; a server error stays until its field is edited.
  const errors: FieldErrors = submitted ? { ...serverErrors, ...validate(values) } : serverErrors;
  const ruleChecks = passwordRuleChecks(values.password);

  const change = (key: FieldKey, value: string) => {
    setValues((current) => ({ ...current, [key]: value }));
    setServerErrors((current) => {
      if (!(key in current)) return current;
      const next = { ...current };
      delete next[key];
      return next;
    });
  };

  const focusFirst = (found: FieldErrors) => {
    const first = FIELD_ORDER.find((key) => found[key]);
    if (first) requestAnimationFrame(() => inputs.current[first]?.focus());
  };

  const submit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (pending.current) return;
    setSubmitted(true);
    setServerErrors({});
    setError('');

    const found = validate(values);
    if (Object.keys(found).length) {
      focusFirst(found);
      return;
    }

    const normalized = values.email.trim().toLowerCase();
    pending.current = true;
    setBusy(true);
    try {
      const response = await fetch('/api/auth/reset-password', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email: normalized, token: values.code.trim(), password: values.password, password_confirmation: values.confirmation }),
      });
      const body = await response.json().catch(() => ({}));
      if (!response.ok || !body.ok) {
        // Field errors from the server (wrong or expired code, password refused, ...) go under their field.
        const fromServer: FieldErrors = {};
        if (body.fields && typeof body.fields === 'object') {
          for (const [field, message] of Object.entries(body.fields as Record<string, unknown>)) {
            const key = SERVER_FIELDS[field];
            if (key && typeof message === 'string' && message) fromServer[key] ??= [message, HINTS[key]];
          }
        }
        setServerErrors(fromServer);
        if (Object.keys(fromServer).length) focusFirst(fromServer);
        else setError(typeof body.error === 'string' && body.error ? body.error : RESET_FAILED);
        return;
      }
      storage.remove(RESET_EMAIL_KEY);
      storage.set('aipt-auth-message', 'Password reset successfully. Log in with your new password.');
      router.replace('/login');
    } catch {
      setError(RESET_FAILED);
    } finally {
      pending.current = false;
      setBusy(false);
    }
  };

  /** Props shared by the four inputs: value, change handler, ref, aria and the length limit. */
  const fieldProps = (key: FieldKey) => ({
    id: `rp-${key}`,
    ref: (element: HTMLInputElement | null) => { inputs.current[key] = element; },
    value: values[key],
    onChange: (event: ChangeEvent<HTMLInputElement>) => change(key, event.target.value),
    maxLength: FIELD_MAX,
    'aria-invalid': errors[key] ? true : undefined,
    'aria-describedby': errors[key] ? `rp-${key}-error` : undefined,
  });
  const fieldClass = (key: FieldKey) => `field ${errors[key] ? 'invalid' : ''}`;
  const fieldError = (key: FieldKey) => errors[key] && <FieldError id={`rp-${key}-error`} message={errors[key]} />;

  return (
    <main className="auth-page auth-centered">
      <AuthCard>
        <form className="login-form simple-auth" onSubmit={submit} noValidate>
          <header>
            <h1>Reset Password</h1>
            <p>If an account uses this email, we sent it a verification code. Enter the code and choose a new password.</p>
          </header>

          <label htmlFor="rp-email">Email Address <em>*</em></label>
          <div className={fieldClass('email')}>
            <EmailIcon />
            <input {...fieldProps('email')} placeholder="Enter your email" type="email" autoComplete="email" autoCapitalize="none" spellCheck={false} />
          </div>
          {fieldError('email')}

          <label htmlFor="rp-code">Verification Code <em>*</em></label>
          <div className={fieldClass('code')}>
            <input {...fieldProps('code')} placeholder="Enter or paste the code from the email" autoComplete="one-time-code" autoCapitalize="none" spellCheck={false} />
          </div>
          {fieldError('code')}

          <label htmlFor="rp-password">New Password <em>*</em></label>
          <div className={fieldClass('password')}>
            <input {...fieldProps('password')} placeholder="Create a new password" type={shown ? 'text' : 'password'} autoComplete="new-password" />
            <button type="button" className="eye" aria-label={shown ? 'Hide password' : 'Show password'} onClick={() => setShown((value) => !value)}>{shown ? 'Hide' : 'Show'}</button>
          </div>
          {fieldError('password')}
          <ul className="password-rules">
            {PASSWORD_RULES.map((rule, index) => (
              <li key={rule} className={ruleChecks[index] ? 'pass' : ''}>{rule}</li>
            ))}
          </ul>

          <label htmlFor="rp-confirmation">Confirm New Password <em>*</em></label>
          <div className={fieldClass('confirmation')}>
            <input {...fieldProps('confirmation')} placeholder="Repeat the new password" type={shown ? 'text' : 'password'} autoComplete="new-password" />
          </div>
          {fieldError('confirmation')}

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

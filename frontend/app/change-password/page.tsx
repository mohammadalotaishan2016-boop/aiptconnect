'use client';

import Link from 'next/link';
import { FormEvent, useEffect, useRef, useState } from 'react';
import { useRouter } from 'next/navigation';
import { AuthCard } from '../../src/components/AuthCard';
import { AUTH_FIELD_MAX, AuthField, EyeIcon, type FieldMessage } from '../../src/components/AuthFieldParts';
import { PASSWORD_RULES, PASSWORD_RULES_MESSAGE, passwordRuleChecks } from '../../src/lib/auth/password-rules';
import { endBrowserSession } from '../../src/lib/auth/end-session';
import { LOGIN_PATHS } from '../../src/lib/auth/role-routing';

const CHANGE_FAILED = 'Unable to change your password right now. Please check your connection and try again.';
const CHANGED_MESSAGE = 'Password changed. Log in with your new password.';

type FieldKey = 'current' | 'password' | 'confirmation';
type FieldErrors = Partial<Record<FieldKey, FieldMessage>>;
type Values = Record<FieldKey, string>;

/** Field order: the cursor goes to the first one with an error. */
const FIELD_ORDER: readonly FieldKey[] = ['current', 'password', 'confirmation'];

const HINTS: Record<FieldKey, string> = {
  current: 'This is the password you use to log in now.',
  password: 'Check the password rules below.',
  confirmation: 'Type the same new password in both boxes.',
};

/** /api/auth/change-password `fields` keys -> this form's fields. */
const SERVER_FIELDS: Record<string, FieldKey> = { current_password: 'current', password: 'password', password_confirmation: 'confirmation' };

const tooLong = (key: FieldKey, what: string): FieldMessage => [`${what} must be at most ${AUTH_FIELD_MAX} characters.`, HINTS[key]];

/** Every field's error at once (empty when the form is valid). Same rules as the server. */
function validate({ current, password, confirmation }: Values): FieldErrors {
  const errors: FieldErrors = {};
  if (!current) errors.current = ['Enter your current password.', HINTS.current];
  else if (current.length > AUTH_FIELD_MAX) errors.current = tooLong('current', 'The password');

  if (!password) errors.password = ['Enter a new password.', PASSWORD_RULES_MESSAGE];
  else if (password.length > AUTH_FIELD_MAX) errors.password = tooLong('password', 'The password');
  else if (!passwordRuleChecks(password).every(Boolean)) errors.password = [PASSWORD_RULES_MESSAGE, HINTS.password];
  else if (current && password === current) errors.password = ['Choose a password different from your current one.', HINTS.password];

  if (!confirmation) errors.confirmation = ['Confirm your new password.', HINTS.confirmation];
  else if (password !== confirmation) errors.confirmation = ['The passwords do not match.', HINTS.confirmation];
  return errors;
}

/** Signed-in user changes their own password (POST /api/auth/change-password), then signs out on every device. */
export default function ChangePasswordPage() {
  const router = useRouter();
  const pending = useRef(false);
  const inputs = useRef<Partial<Record<FieldKey, HTMLInputElement | null>>>({});
  const [values, setValues] = useState<Values>({ current: '', password: '', confirmation: '' });
  const [shown, setShown] = useState(false);
  const [submitted, setSubmitted] = useState(false);
  const [serverErrors, setServerErrors] = useState<FieldErrors>({});
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  /** Laravel-login clients cannot change their password here (decision 3a): the page shows this instead. */
  const [laravelNotice, setLaravelNotice] = useState('');

  // The form shows at once; the server then says whether this account can change its password here.
  useEffect(() => {
    let active = true;
    fetch('/api/auth/change-password', { cache: 'no-store' })
      .then(async (response) => {
        if (!active) return;
        if (response.status === 401) { router.replace(LOGIN_PATHS.client); return; }
        const body = await response.json().catch(() => ({}));
        if (body.mode === 'laravel' && typeof body.message === 'string') setLaravelNotice(body.message);
      })
      .catch(() => undefined); // Offline: the submit shows the friendly error.
    return () => { active = false; };
  }, [router]);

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

    pending.current = true;
    setBusy(true);
    try {
      const response = await fetch('/api/auth/change-password', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ current_password: values.current, password: values.password, password_confirmation: values.confirmation }),
      });
      const body = await response.json().catch(() => ({}));
      if (response.status === 401) {
        await endBrowserSession('local', typeof body.error === 'string' ? body.error : undefined);
        router.replace(LOGIN_PATHS.client);
        return;
      }
      if (response.status === 409 && body.code === 'laravel_account') {
        setLaravelNotice(body.error);
        return;
      }
      if (!response.ok || !body.ok) {
        const fromServer: FieldErrors = {};
        if (body.fields && typeof body.fields === 'object') {
          for (const [field, message] of Object.entries(body.fields as Record<string, unknown>)) {
            const key = SERVER_FIELDS[field];
            if (key && typeof message === 'string' && message) fromServer[key] ??= [message, HINTS[key]];
          }
        }
        setServerErrors(fromServer);
        if (Object.keys(fromServer).length) focusFirst(fromServer);
        else setError(typeof body.error === 'string' && body.error ? body.error : CHANGE_FAILED);
        return;
      }
      // Decision 1a: sign out on every device, then log in again with the new password.
      await endBrowserSession('global', CHANGED_MESSAGE);
      router.replace(body.login_path === LOGIN_PATHS.admin ? LOGIN_PATHS.admin : LOGIN_PATHS.client);
    } catch {
      setError(CHANGE_FAILED);
    } finally {
      pending.current = false;
      setBusy(false);
    }
  };

  const field = (key: FieldKey) => ({
    id: `cp-${key}`,
    inputRef: (element: HTMLInputElement | null) => { inputs.current[key] = element; },
    value: values[key],
    onChange: (event: { target: { value: string } }) => change(key, event.target.value),
    error: errors[key],
    type: shown ? 'text' : 'password',
  });

  return (
    <main className="auth-page auth-centered">
      <AuthCard>
        {laravelNotice ? (
          <div className="login-form simple-auth">
            <header>
              <h1>Change Password</h1>
              <p>{laravelNotice}</p>
            </header>
            <p className="access">
              <Link href="/forgot-password">Forgot password</Link> · <Link href="/client-dashboard">Back to dashboard</Link>
            </p>
          </div>
        ) : (
          <form className="login-form simple-auth" onSubmit={submit} noValidate>
            <header>
              <h1>Change Password</h1>
              <p>Enter your current password, then choose a new one. You will be signed out on every device.</p>
            </header>

            <AuthField {...field('current')} label="Current Password" placeholder="Enter your current password" autoComplete="current-password" />

            <AuthField
              {...field('password')}
              label="New Password"
              placeholder="Create a new password"
              autoComplete="new-password"
              trailing={<button type="button" className="eye" aria-label={shown ? 'Hide passwords' : 'Show passwords'} onClick={() => setShown((value) => !value)}><EyeIcon shown={shown} /></button>}
            />
            <ul className="password-rules">
              {PASSWORD_RULES.map((rule, index) => (
                <li key={rule} className={ruleChecks[index] ? 'pass' : ''}>{rule}</li>
              ))}
            </ul>

            <AuthField {...field('confirmation')} label="Confirm New Password" placeholder="Repeat the new password" autoComplete="new-password" />

            {error && <p className="trouble" role="alert">{error}</p>}

            <button className="primary-button" type="submit" disabled={busy}>
              {busy ? 'Changing password…' : 'Change password'}
            </button>

            <p className="access">
              <Link href="/forgot-password">Forgot your current password?</Link>
            </p>
          </form>
        )}
      </AuthCard>
    </main>
  );
}

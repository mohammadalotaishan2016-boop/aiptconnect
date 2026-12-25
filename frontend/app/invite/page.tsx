'use client';

import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { AuthCard } from '../../src/components/AuthCard';
import { AuthField, EyeIcon, FieldError, LockIcon, type FieldMessage } from '../../src/components/AuthFieldParts';
import {
  isStrongPassword, PASSWORD_RULES, PASSWORD_RULES_MESSAGE, passwordContainsPersonalInfo, passwordRuleChecks,
  PERSONAL_INFO_MESSAGE,
} from '../../src/lib/auth/password-rules';
import { FormEvent, useEffect, useMemo, useState } from 'react';

/** Errors shown under the field they belong to (task REG). */
type FieldErrors = Partial<Record<'fullName' | 'password' | 'confirm', FieldMessage>>;

type InvitationInfo = {
  invitation_id: string;
  email: string;
  role: string;
  client_name: string | null;
  max_devices: number;
  /** Suggested full name (clients: the registration contact person); prefills the field, still editable. */
  full_name?: string | null;
};

type PageState = 'loading' | 'valid' | 'done' | 'error';

export default function InvitePage() {
  const router = useRouter();
  const [state, setState] = useState<PageState>('loading');
  const [invitation, setInvitation] = useState<InvitationInfo | null>(null);
  const [errorMessage, setErrorMessage] = useState('');
  const [errorCode, setErrorCode] = useState('');

  const [fullName, setFullName] = useState('');
  const [password, setPassword] = useState('');
  const [confirm, setConfirm] = useState('');
  const [showPw, setShowPw] = useState(false);
  const [busy, setBusy] = useState(false);
  const [fieldError, setFieldError] = useState('');
  const [fieldErrors, setFieldErrors] = useState<FieldErrors>({});
  /** Removes one field's error while the client edits that field. */
  const clearFieldError = (key: keyof FieldErrors) =>
    setFieldErrors((prev) => (prev[key] ? { ...prev, [key]: undefined } : prev));

  useEffect(() => {
    const token = new URLSearchParams(window.location.search).get('token')?.trim() ?? '';
    if (token.length < 32) {
      setErrorMessage('This invitation link is invalid. Ask the administrator for a new invitation.');
      setState('error');
      return;
    }
    void (async () => {
      try {
        const res = await fetch(`/api/invitation/verify?token=${encodeURIComponent(token)}`);
        const body = await res.json().catch(() => ({}));
        if (!res.ok || !body.valid) {
          setErrorCode(body.code ?? '');
          setErrorMessage(body.error ?? 'This invitation is invalid or expired.');
          setState('error');
          return;
        }
        setInvitation(body as InvitationInfo);
        const suggestedName = typeof body.full_name === 'string' ? body.full_name.trim() : '';
        if (suggestedName) setFullName((current) => current || suggestedName);
        setState('valid');
      } catch {
        setErrorMessage('Unable to verify the invitation. Check your connection and try again.');
        setState('error');
      }
    })();
  }, []);

  // Shared rules (frontend/src/lib/auth/password-rules.ts): the same ones registration, reset and invite-user use.
  const strengthChecks = useMemo(
    () => [
      ...passwordRuleChecks(password),
      Boolean(password) && !passwordContainsPersonalInfo(password, fullName, invitation?.email ?? ''),
    ],
    [password, fullName, invitation?.email],
  );

  const submit = async (event: FormEvent) => {
    event.preventDefault();
    setFieldError('');
    if (!invitation) return;
    // Check every field in one pass so all problems show together, each under its own field.
    const errors: FieldErrors = {};
    if (fullName.trim().length < 2) errors.fullName = ['Enter your full name.', 'At least 2 characters.'];
    if (!isStrongPassword(password)) errors.password = ['Choose a stronger password.', PASSWORD_RULES_MESSAGE];
    else if (passwordContainsPersonalInfo(password, fullName, invitation.email)) errors.password = ['Choose a different password.', PERSONAL_INFO_MESSAGE];
    if (!confirm) errors.confirm = ['Re-enter your password.', 'Type the same password again.'];
    else if (password !== confirm) errors.confirm = ['Passwords do not match.', 'Type the same password in both fields.'];
    setFieldErrors(errors);
    if (Object.keys(errors).length) return;
    setBusy(true);
    try {
      const token = new URLSearchParams(window.location.search).get('token')?.trim() ?? '';
      const res = await fetch('/api/invitation/accept', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ token, full_name: fullName.trim(), password }),
      });
      const body = await res.json().catch(() => ({}));
      if (!res.ok) {
        const message = typeof body.error === 'string' && body.error ? body.error : 'Unable to create your account. Try again or contact the administrator.';
        if (body.field === 'password') setFieldErrors({ password: ['Choose a different password.', message] });
        else setFieldError(message);
        return;
      }
      // Clients go straight to the client login with their email filled in; then to the client dashboard.
      if (invitation.role === 'client') {
        router.replace(`/login?activated=1&email=${encodeURIComponent(invitation.email)}`);
        return;
      }
      setState('done');
    } catch {
      setFieldError('Unable to reach the service. Check your connection.');
    } finally {
      setBusy(false);
    }
  };

  const roleLabel = invitation?.role === 'administrator' ? 'Administrator' : 'Client';

  return (
    <main className="auth-page auth-centered">
      <AuthCard>
        <div className="login-form">
          {state === 'loading' && (
            <>
              <header>
                <h1>Verifying invitation</h1>
                <p>Please wait...</p>
              </header>
              <p className="trouble">Checking your invitation link...</p>
            </>
          )}

          {state === 'error' && (
            <>
              <header>
                <h1>Invitation unavailable</h1>
              </header>
              <p className="trouble" role="alert">{errorMessage}</p>
              {errorCode === 'expired' && (
                <p className="auth-link">Ask your administrator to resend the invitation.</p>
              )}
              {errorCode === 'revoked' && (
                <p className="auth-link">This invitation was cancelled. Contact your administrator for a new one.</p>
              )}
              {errorCode === 'consumed' && (
                <p className="auth-link">
                  This invitation was already used. <Link href="/login">Sign in</Link> or contact your administrator.
                </p>
              )}
              {!errorCode && (
                <p className="auth-link"><Link href="/login">Return to login</Link></p>
              )}
            </>
          )}

          {state === 'valid' && invitation && (
            <>
              <header>
                <h1>{invitation.role === 'client' ? 'Activate your client portal account' : 'Accept invitation'}</h1>
                <p>
                  {invitation.role === 'client'
                    ? 'Set your password. Then log in with your email address (or username) and this password.'
                    : 'Set your password to activate your account.'}
                </p>
              </header>

              <form onSubmit={(e) => void submit(e)} noValidate>
                <div className="form-group">
                  <label htmlFor="inv-email">{invitation.role === 'client' ? 'Login email' : 'Email'}</label>
                  <input
                    id="inv-email"
                    type="email"
                    value={invitation.email}
                    readOnly
                    className="input-readonly"
                    aria-describedby="inv-role-info"
                  />
                </div>

                <div className="form-group">
                  <label htmlFor="inv-role">Role</label>
                  <input
                    id="inv-role"
                    type="text"
                    value={roleLabel + (invitation.client_name ? ` — ${invitation.client_name}` : '')}
                    readOnly
                    className="input-readonly"
                  />
                </div>

                <div className="form-group">
                  <label htmlFor="inv-devices">Maximum allowed devices</label>
                  <input
                    id="inv-devices"
                    type="text"
                    value={invitation.max_devices}
                    readOnly
                    className="input-readonly"
                  />
                </div>

                <div className="form-group">
                  <label htmlFor="inv-name">Full name <em>*</em></label>
                  <input
                    id="inv-name"
                    type="text"
                    autoFocus
                    required
                    minLength={2}
                    maxLength={200}
                    value={fullName}
                    onChange={(e) => { setFullName(e.target.value); clearFieldError('fullName'); }}
                    placeholder="Your full name"
                    disabled={busy}
                    aria-invalid={fieldErrors.fullName ? true : undefined}
                    aria-describedby={fieldErrors.fullName ? 'inv-name-error' : undefined}
                  />
                  {fieldErrors.fullName && <FieldError id="inv-name-error" message={fieldErrors.fullName} />}
                </div>

                {/* Same password box as the login page (.field + lock icon + eye button, app/auth-centered.css); not inside
                    .form-group, whose input border rule would draw a second box inside the field. */}
                <div>
                  <AuthField
                    id="inv-password"
                    label="Password"
                    icon={<LockIcon />}
                    type={showPw ? 'text' : 'password'}
                    required
                    minLength={8}
                    value={password}
                    onChange={(e) => { setPassword(e.target.value); clearFieldError('password'); }}
                    placeholder="Choose a password"
                    disabled={busy}
                    autoComplete="new-password"
                    error={fieldErrors.password}
                    trailing={(
                      <button
                        type="button"
                        className="eye"
                        onClick={() => setShowPw((v) => !v)}
                        aria-label={showPw ? 'Hide password' : 'Show password'}
                      >
                        <EyeIcon shown={showPw} />
                      </button>
                    )}
                  />
                  {password && (
                    <ul className="strength-list" aria-live="polite">
                      {PASSWORD_RULES.map((rule, index) => (
                        <li key={rule} className={strengthChecks[index] ? 'met' : ''}>{rule}</li>
                      ))}
                      <li className={strengthChecks[PASSWORD_RULES.length] ? 'met' : ''}>Does not contain your name or email</li>
                    </ul>
                  )}
                </div>

                {/* Same box, lock icon and Show/Hide button as Password (one toggle shows or hides both). */}
                <div>
                  <AuthField
                    id="inv-confirm"
                    label="Confirm password"
                    icon={<LockIcon />}
                    type={showPw ? 'text' : 'password'}
                    required
                    value={confirm}
                    onChange={(e) => { setConfirm(e.target.value); clearFieldError('confirm'); }}
                    placeholder="Repeat your password"
                    disabled={busy}
                    autoComplete="new-password"
                    error={fieldErrors.confirm}
                    trailing={(
                      <button
                        type="button"
                        className="eye"
                        onClick={() => setShowPw((v) => !v)}
                        aria-label={showPw ? 'Hide password' : 'Show password'}
                      >
                        <EyeIcon shown={showPw} />
                      </button>
                    )}
                  />
                </div>

                {fieldError && (
                  <p className="trouble" role="alert">{fieldError}</p>
                )}

                <button
                  type="submit"
                  className="primary-button"
                  disabled={busy || !fullName.trim() || !password || !confirm}
                >
                  {busy ? 'Activating...' : invitation.role === 'client' ? 'Set password & continue to login' : 'Activate account'}
                </button>
              </form>
            </>
          )}

          {state === 'done' && (
            <>
              <header>
                <h1>Account activated</h1>
              </header>
              <p className="trouble" style={{ color: 'inherit' }}>
                Your account has been created and is ready to use.
              </p>
              <p className="auth-link">
                <Link href="/login" className="primary-button" style={{ display: 'inline-block', marginTop: '1rem' }}>
                  Sign in
                </Link>
              </p>
            </>
          )}
        </div>
      </AuthCard>
    </main>
  );
}

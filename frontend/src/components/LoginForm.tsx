'use client';

import Link from 'next/link';
import { AuthCard } from './AuthCard';
import { EmailIcon, FieldError, type FieldMessage } from './AuthFieldParts';
import { safeLocalStorage, safeSessionStorage } from '../lib/safe-storage';
import { FormEvent, useEffect, useRef, useState } from 'react';
import { useRouter } from 'next/navigation';
import { getSupabaseBrowserClient } from '../lib/supabase/browser';
import { destinations, getRoleDestination, LOGIN_PATHS, type LoginPortal } from '../lib/auth/role-routing';
import { LOGIN_EMAIL_MAX, LOGIN_PASSWORD_MAX, PORTAL_USERNAME } from '../lib/auth/portal-username';

const PORTAL_TEXT: Record<LoginPortal, {
  title: string;
  subtitle: string;
  loginLabel: string;
  loginPlaceholder: string;
  requiredLogin: FieldMessage;
  invalidLogin: FieldMessage;
}> = {
  client: {
    title: 'Welcome Back',
    subtitle: 'Glad to see you again. Log in to your account.',
    loginLabel: 'Email',
    loginPlaceholder: 'Enter your email address',
    requiredLogin: ['Email is required.', 'Enter your email (e.g., name@domain.com).'],
    invalidLogin: ['The email you entered is not valid!', 'Enter your email (e.g., name@domain.com).'],
  },
  admin: {
    title: 'Administrator Login',
    subtitle: 'Sign in to the AIP&T administration portal.',
    loginLabel: 'Username or email',
    loginPlaceholder: 'Enter your username or email',
    requiredLogin: ['Email or username is required.', 'Enter your email (e.g., name@domain.com) or your username.'],
    invalidLogin: ['The email or username you entered is not valid!', 'Enter your email (e.g., name@domain.com) or your username.'],
  },
};

const LOGIN_TOO_LONG: FieldMessage = ['The email you entered is too long.', `Use at most ${LOGIN_EMAIL_MAX} characters.`];
const PASSWORD_REQUIRED: FieldMessage = ['Password is required.', 'Enter the password already registered for this account.'];
const PASSWORD_TOO_LONG: FieldMessage = ['The password you entered is too long.', `Use at most ${LOGIN_PASSWORD_MAX} characters.`];
const NETWORK_ERROR = 'Unable to log in. Please check your connection and try again.';
/** Login needs to remember this device (device limit); shown when the browser blocks site data. */
const STORAGE_BLOCKED = 'Your browser is blocking storage for this site. Allow cookies and site data for this site, then try again.';

/** Shown when a non-staff account somehow gets a session on the administrator login page. */
const ADMIN_ONLY_MESSAGE = 'This login is for AIP&T administrators only. Clients can log in at the client portal.';
/** Shown when a non-client account somehow gets a session on the client login page. */
const CLIENT_ONLY_MESSAGE = 'This login is for AIP&T clients only. Administrators can log in at the administrator portal.';

const validEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

/** Email (lowercased) or username (as typed), trimmed. */
function normalizeLogin(value: string): { login: string; isEmail: boolean; valid: boolean } {
  const trimmed = value.trim();
  const isEmail = trimmed.includes('@');
  const login = isEmail ? trimmed.toLowerCase() : trimmed;
  return { login, isEmail, valid: isEmail ? validEmail.test(login) && login.length <= LOGIN_EMAIL_MAX : PORTAL_USERNAME.test(login) };
}

/** The login field's error, or null when it is valid. */
function loginFieldError(value: string, portal: LoginPortal): FieldMessage | null {
  const { login, valid } = normalizeLogin(value);
  if (!login) return PORTAL_TEXT[portal].requiredLogin;
  if (login.length > LOGIN_EMAIL_MAX) return LOGIN_TOO_LONG;
  return valid ? null : PORTAL_TEXT[portal].invalidLogin;
}

/** The password field's error, or null when it is valid (spaces are kept: they can be part of a password). */
function passwordFieldError(password: string): FieldMessage | null {
  if (password.length === 0) return PASSWORD_REQUIRED;
  if (password.length > LOGIN_PASSWORD_MAX) return PASSWORD_TOO_LONG;
  return null;
}

type Modal =
  | { type: 'locked'; email: string }
  | { type: 'invalid'; remaining: number | null; isEmail: boolean }
  | { type: 'status'; message: string };

export function LoginForm({ portal }: { portal: LoginPortal }) {
  const text = PORTAL_TEXT[portal];
  const router = useRouter();
  const requestPending = useRef(false);
  const loginInput = useRef<HTMLInputElement>(null);
  const passwordInput = useRef<HTMLInputElement>(null);
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [submitted, setSubmitted] = useState(false);
  const [serverError, setServerError] = useState('');
  const [busy, setBusy] = useState(false);
  const [modal, setModal] = useState<Modal | null>(null);
  const [unblockState, setUnblockState] = useState<'idle' | 'sending' | 'sent' | 'error'>('idle');
  const [notice, setNotice] = useState('');

  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    // From the invitation page (/invite) after a client set their password: email filled in, password next.
    if (portal === 'client' && params.get('activated') === '1') {
      const activatedEmail = (params.get('email') ?? '').trim();
      const checked = normalizeLogin(activatedEmail);
      if (checked.isEmail && checked.valid) {
        setEmail(activatedEmail);
        passwordInput.current?.focus();
      }
      setNotice('Your account is active. Log in with your email address and your new password.');
    }
    if (params.get('config_error') === 'supabase') {
      setServerError('Supabase configuration is missing. Please contact support or try again after deployment configuration is restored.');
    }
    if (new URLSearchParams(window.location.search).get('session_expired') === '1') {
      setServerError('Your session has expired. Please log in again.');
    }

    const message = safeSessionStorage.get('aipt-auth-message');
    if (message) {
      setServerError(message);
      safeSessionStorage.remove('aipt-auth-message');
    }
  }, [portal]);

  const emailError = submitted ? loginFieldError(email, portal) : null;
  const passwordError = submitted ? passwordFieldError(password) : null;

  async function requestUnblock(lockedEmail: string) {
    if (unblockState === 'sending' || unblockState === 'sent') return;
    setUnblockState('sending');
    try {
      const response = await fetch('/api/auth/unblock-request', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email: lockedEmail }),
      });
      setUnblockState(response.ok ? 'sent' : 'error');
    } catch {
      setUnblockState('error');
    }
  }

  function closeModal() {
    setModal(null);
    setUnblockState('idle');
  }

  /**
   * This browser's device id, kept in localStorage so the device limit counts it once. Null when the browser blocks
   * storage (the id cannot be kept, so every login would count as a new device): the login is refused with a message.
   */
  function getDeviceFingerprint(): string | null {
    const key = 'aipt-device-fp';
    const saved = safeLocalStorage.get(key);
    if (saved) return saved;
    const fp = crypto.randomUUID();
    safeLocalStorage.set(key, fp);
    return safeLocalStorage.get(key) === fp ? fp : null;
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (requestPending.current) return;

    setSubmitted(true);
    setServerError('');

    const loginInvalid = loginFieldError(email, portal) !== null;
    if (loginInvalid || passwordFieldError(password)) {
      // Move the cursor (and the screen) to the first field that needs fixing.
      (loginInvalid ? loginInput : passwordInput).current?.focus();
      return;
    }
    const { login: normalizedLogin, isEmail } = normalizeLogin(email);

    const supabase = getSupabaseBrowserClient();
    if (!supabase) {
      setServerError('Supabase configuration is missing. Please contact support or try again after deployment configuration is restored.');
      return;
    }

    const deviceFingerprint = getDeviceFingerprint();
    if (!deviceFingerprint) {
      setServerError(STORAGE_BLOCKED);
      return;
    }

    requestPending.current = true;
    setBusy(true);

    try {
      const response = await fetch('/api/auth/login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          login: normalizedLogin,
          password,
          device_fingerprint: deviceFingerprint,
          ...(portal === 'admin' ? { portal: 'admin' } : {}),
        }),
      });
      const body = await response.json().catch(() => ({}));

      if (response.status === 429) {
        setServerError(body.error || 'Too many login attempts. Please wait before trying again.');
        return;
      }

      // New device is waiting for approval from an existing logged-in device
      if (response.ok && body.waiting && body.request_id) {
        router.push(`/login/waiting?id=${body.request_id}`);
        return;
      }

      if (response.ok && body.ok) {
        // Laravel client login: the server already opened the session (httpOnly cookies).
        if (body.session !== 'set') {
          // Supabase-password path (staff, and clients with Supabase accounts). A staff username login: the server
          // returns the account email after the password was accepted.
          const signInEmail = isEmail ? normalizedLogin : typeof body.sign_in_email === 'string' ? body.sign_in_email : '';
          if (!signInEmail) {
            setServerError('Sign-in failed. Please try again.');
            return;
          }
          const { error: signInError } = await supabase.auth.signInWithPassword({
            email: signInEmail,
            password,
          });
          if (signInError) {
            setServerError('Sign-in failed. Please try again.');
            return;
          }
        }
        // Set the device fingerprint as an httpOnly cookie for middleware validation
        await fetch('/api/auth/set-device-cookie', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ fingerprint: deviceFingerprint }),
        }).catch(() => undefined);
        const destination = await getRoleDestination(supabase);
        // The role is checked again from `profiles` after sign-in (the server already refuses the wrong kind of
        // account before any password check): only staff stay signed in on the administrator page, only clients on
        // the client page.
        const expected = portal === 'admin' ? destinations.administrator : destinations.client;
        if (destination !== expected) {
          await supabase.auth.signOut({ scope: 'local' });
          setModal({ type: 'status', message: portal === 'admin' ? ADMIN_ONLY_MESSAGE : CLIENT_ONLY_MESSAGE });
          return;
        }
        router.push(destination);
        return;
      }

      const code: string = body.code ?? '';

      if (response.status === 423 || code === 'account_locked') {
        // The unblock request needs the account email; a username login shows the lock message only.
        setModal(isEmail
          ? { type: 'locked', email: normalizedLogin }
          : { type: 'status', message: body.error || 'This account is locked. Please contact an administrator.' });
        return;
      }

      if (response.status === 403) {
        if (code === 'device_limit_hard') {
          setModal({ type: 'status', message: 'You have reached your maximum device limit. Please log out from an existing device or contact an administrator.' });
          return;
        }
        if (code === 'account_pending') {
          setModal({ type: 'status', message: 'Your account is waiting for administrator approval. Please wait up to 24 hours while we validate your registration.' });
          return;
        }
        if (code === 'account_suspended') {
          setModal({ type: 'status', message: 'Your account has been suspended. Please contact the administrator for assistance.' });
          return;
        }
        if (code === 'account_inactive' || code === 'not_linked') {
          setModal({ type: 'status', message: body.error });
          return;
        }
        if (code === 'account_deactivated') {
          setModal({ type: 'status', message: 'This account is deactivated. Please contact the administrator if you believe this is a mistake.' });
          return;
        }
        setModal({ type: 'status', message: 'Your account cannot log in at this time. Please contact support.' });
        return;
      }

      if (response.status === 401 && code === 'invalid_credentials') {
        const remaining = body.attempts_remaining == null ? null : Number(body.attempts_remaining);
        setModal({ type: 'invalid', remaining, isEmail });
        return;
      }

      setServerError(body.error || 'Unable to log in. Please try again.');
    } catch {
      // Network failure or an unexpected reply: never show the browser's raw error text.
      setServerError(NETWORK_ERROR);
    } finally {
      requestPending.current = false;
      setBusy(false);
    }
  }

  return (
    <main className="auth-page auth-centered">
      <AuthCard>
        <form className="login-form" onSubmit={submit} noValidate>
          <header>
            <h1 id="login-title">{text.title}</h1>
            <p>{text.subtitle}</p>
          </header>

          <label htmlFor="email">
            {text.loginLabel} <em>*</em>
          </label>
          <div className={`field ${emailError ? 'invalid' : ''}`}>
            <EmailIcon />
            <input
              id="email"
              ref={loginInput}
              aria-invalid={emailError ? true : undefined}
              aria-describedby={emailError ? 'email-error' : undefined}
              value={email}
              onChange={(event) => setEmail(event.target.value)}
              placeholder={text.loginPlaceholder}
              type="text"
              autoComplete="username"
              autoCapitalize="none"
              spellCheck={false}
            />
          </div>
          {emailError && <FieldError id="email-error" message={emailError} />}

          <label htmlFor="password">
            Password <em>*</em>
          </label>
          <div className={`field ${passwordError ? 'invalid' : ''}`}>
            <span className="field-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2" /><path d="M8 11V8a4 4 0 0 1 8 0v3" /></svg></span>
            <input
              id="password"
              ref={passwordInput}
              aria-invalid={passwordError ? true : undefined}
              aria-describedby={passwordError ? 'password-error' : undefined}
              value={password}
              onChange={(event) => setPassword(event.target.value)}
              placeholder="Enter your password"
              type={showPassword ? 'text' : 'password'}
              autoComplete="current-password"
            />
            <button
              type="button"
              className="eye"
              aria-label={showPassword ? 'Hide password' : 'Show password'}
              onClick={() => setShowPassword(!showPassword)}
            >
              {showPassword
                ? <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 6.1A10.6 10.6 0 0 1 12 6c6 0 9.5 6 9.5 6a17.4 17.4 0 0 1-3.2 3.9M6.6 7.6A17 17 0 0 0 2.5 12S6 18 12 18a9.7 9.7 0 0 0 4.4-1M9.9 9.9a3 3 0 0 0 4.2 4.2" /></svg>
                : <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12S6 6 12 6s9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" /><circle cx="12" cy="12" r="3" /></svg>}
            </button>
          </div>
          {passwordError && <FieldError id="password-error" message={passwordError} />}

          <div className="form-options">
            <span />
            <Link href="/forgot-password">Forgot Password?</Link>
          </div>

          <button className="primary-button" type="submit" disabled={busy}>
            {busy ? 'Logging in…' : 'Login'}
          </button>

          {(emailError || passwordError || serverError) && (
            <p className="trouble">
              {serverError || 'Please check your details and try again.'}
            </p>
          )}
          {notice && !serverError && !emailError && !passwordError && (
            <p className="trouble login-success" role="status">{notice}</p>
          )}

          {portal === 'client' ? (
            <>
              <p className="auth-link">
                Don&apos;t have an account? <Link href="/register">Register</Link>
              </p>
              <p className="auth-link">
                AIP&amp;T staff? <Link href={LOGIN_PATHS.admin}>Administrator login</Link>
              </p>
            </>
          ) : (
            <p className="auth-link">
              Are you a client? <Link href={LOGIN_PATHS.client}>Log in to the client portal</Link>
            </p>
          )}
        </form>
      </AuthCard>

      {/* Account locked modal */}
      {modal?.type === 'locked' && (
        <div
          className="approval-modal-backdrop"
          role="presentation"
          onMouseDown={closeModal}
        >
          <section
            className="approval-modal login-locked-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="locked-title"
            onMouseDown={(e) => e.stopPropagation()}
          >
            <div className="approval-modal-icon">🔒</div>
            <h2 id="locked-title">Your account has been locked</h2>
            <p>
              Your account was locked after five failed login attempts. You can
              reset your password, or submit an unblock request for an
              administrator to review.
            </p>
            {unblockState === 'sent' ? (
              <p className="trouble login-success">
                Unblock request sent. An administrator will review it shortly.
              </p>
            ) : (
              <button
                type="button"
                className="primary-button"
                disabled={unblockState === 'sending'}
                onClick={() => requestUnblock(modal.email)}
              >
                {unblockState === 'sending' ? 'Sending…' : 'Request unblock'}
              </button>
            )}
            {unblockState === 'error' && (
              <p className="trouble">Unable to send request. Please try again.</p>
            )}
            <div className="form-options" style={{ marginTop: '0.75rem' }}>
              <Link href="/forgot-password" onClick={closeModal}>
                Forgot Password?
              </Link>
              <button type="button" onClick={closeModal}>
                Close
              </button>
            </div>
          </section>
        </div>
      )}

      {/* Invalid credentials modal */}
      {modal?.type === 'invalid' && (
        <div
          className="approval-modal-backdrop"
          role="presentation"
          onMouseDown={closeModal}
        >
          <section
            className="approval-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="invalid-title"
            onMouseDown={(e) => e.stopPropagation()}
          >
            <div className="approval-modal-icon">!</div>
            <h2 id="invalid-title">Invalid credentials</h2>
            <p>
              {(() => {
                // Client page: name only what was typed (email by default; a username only with Laravel sign-in).
                const incorrect = portal === 'client'
                  ? `The ${modal.isEmail ? 'email' : 'username'} or password is incorrect.`
                  : 'The email, username or password is incorrect.';
                return modal.remaining === null
                  ? incorrect
                  : `${incorrect} You have ${modal.remaining} attempt${modal.remaining === 1 ? '' : 's'} remaining before your account is locked.`;
              })()}
            </p>
            <button type="button" onClick={closeModal}>
              Try again
            </button>
          </section>
        </div>
      )}

      {/* Status modals (pending / suspended / deactivated / unavailable) */}
      {modal?.type === 'status' && (
        <div
          className="approval-modal-backdrop"
          role="presentation"
          onMouseDown={closeModal}
        >
          <section
            className="approval-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="status-title"
            onMouseDown={(e) => e.stopPropagation()}
          >
            <div className="approval-modal-icon">⌛</div>
            <h2 id="status-title">Unable to log in</h2>
            <p>{modal.message}</p>
            <button type="button" onClick={closeModal}>
              Okay, I understand
            </button>
          </section>
        </div>
      )}
    </main>
  );
}

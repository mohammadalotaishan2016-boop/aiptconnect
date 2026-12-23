'use client';
import Link from 'next/link';
import { AuthCard } from '../../src/components/AuthCard';
import { EyeIcon } from '../../src/components/AuthFieldParts';
import { cloneElement, FormEvent, isValidElement, ReactElement, ReactNode, useEffect, useId, useMemo, useRef, useState } from 'react';
import { useRouter } from 'next/navigation';
import { z } from 'zod';
import { COUNTRIES, countryFlag } from '../../src/lib/countries';
import { fetchSupabaseFunction, getSupabaseBrowserClient } from '../../src/lib/supabase/browser';
import { STAFF_USERNAME, STAFF_USERNAME_HINT } from '../../src/lib/auth/portal-username';
import { passwordContainsPersonalInfo, passwordRuleChecks } from '../../src/lib/auth/password-rules';
import { safeSessionStorage } from '../../src/lib/safe-storage';

const REGISTERED_MESSAGE =
  'Registration Successful — Your account has been created and is currently awaiting administrator approval. Please allow up to 24 hours for review.';

// ── Validation ──────────────────────────────────────────────────────────────
const schema = z.object({
  fullName: z.string().min(2, 'Enter at least 2 characters.'),
  companyName: z.string().min(1, 'Company name is required.'),
  email: z.string().regex(/^[^\s@]+@[^\s@]+\.[^\s@]+$/, 'Enter a valid email address.'),
  dialCode: z.string().min(1, 'Select a dial code.'),
  localPhone: z.string().min(1, 'Enter your phone number.'),
  country: z.string().min(1, 'Select a country.'),
  address: z.string().min(1, 'Enter your address.'),
});

const E164 = /^\+[1-9]\d{6,14}$/;

/** New Client extras, same fields and limits as Laravel `portal_clients` (POST /client/register). */
const newClientSchema = z.object({
  city: z.string().max(100, 'City must be at most 100 characters.'),
  language: z.enum(['en', 'ar'], { message: 'Select a language.' }),
  applicantName: z.string().min(1, 'Enter the applicant name.').max(500, 'Applicant name must be at most 500 characters.'),
  applicantAddress: z.string().min(1, 'Enter the applicant address.').max(2000, 'Applicant address must be at most 2000 characters.'),
  representativeName: z.string().min(1, 'Enter the legal representative name.').max(255, 'Must be at most 255 characters.'),
  representativeTitle: z.string().min(1, 'Enter the legal representative title.').max(255, 'Must be at most 255 characters.'),
});

/** Languages Laravel accepts at registration (its client portal offers English and Arabic). */
const LANGUAGES = [{ value: 'en', label: 'English' }, { value: 'ar', label: 'Arabic' }] as const;

/** Error keys each tab shows under a field. Any other key (e.g. an unexpected server field) is listed in the form message. */
const SHOWN_ERRORS: Record<Kind, readonly string[]> = {
  new_company: ['fullName', 'contactPerson', 'username', 'companyName', 'email', 'localPhone', 'country', 'city', 'address',
    'language', 'applicantName', 'applicantAddress', 'representativeName', 'representativeTitle', 'password', 'confirmPassword'],
  existing_company: ['fullName', 'companyName', 'email', 'localPhone', 'country', 'address', 'password', 'confirmPassword'],
};

const CHECK_FIELDS = 'Please check the highlighted fields.';
const REGISTER_NETWORK_ERROR = 'Unable to create your account. Please check your connection and try again.';
const VERIFY_NETWORK_ERROR = 'Unable to verify the invitation. Please check your connection and try again.';

type Kind = 'new_company' | 'existing_company';
type Company = { id: string; assigned_id: number; company_name: string };
type StoredInvitation = { claim_id: string; email: string; company: Company };

/** Supabase sign-up error -> friendly text (a failed request never shows the browser's raw "Failed to fetch"). */
const authError = (error: { code?: string; message?: string; name?: string }) =>
  error.code === 'email_exists' || error.code === 'user_already_exists'
    ? 'An account with this email already exists. Please log in.'
    : error.name === 'AuthRetryableFetchError' || /failed to fetch|network/i.test(error.message ?? '')
      ? REGISTER_NETWORK_ERROR
      : error.message || 'Unable to create your account.';

// ── DialCodePicker ──────────────────────────────────────────────────────────
function DialCodePicker({ value, onChange }: { value: string; onChange: (code: string) => void }) {
  const [open, setOpen] = useState(false);
  const [search, setSearch] = useState('');
  const ref = useRef<HTMLDivElement>(null);

  useEffect(() => {
    if (!open) return;
    const handler = (e: MouseEvent) => {
      if (ref.current && !ref.current.contains(e.target as Node)) setOpen(false);
    };
    document.addEventListener('mousedown', handler);
    return () => document.removeEventListener('mousedown', handler);
  }, [open]);

  const filtered = useMemo(() => {
    const q = search.toLowerCase();
    return COUNTRIES.filter((c) => c.dialCode.includes(q) || c.name.toLowerCase().includes(q));
  }, [search]);

  const selected = COUNTRIES.find((c) => c.dialCode === value) ?? COUNTRIES[0];

  return (
    <div className="picker-wrap" ref={ref}>
      <button
        type="button"
        className="picker-trigger"
        onClick={() => setOpen((v) => !v)}
        aria-haspopup="listbox"
        aria-expanded={open}
      >
        <span className="picker-flag">{countryFlag(selected.iso2)}</span>
        <span className="picker-code">{selected.dialCode}</span>
        <span className="picker-caret">▾</span>
      </button>
      {open && (
        <div className="picker-dropdown" role="listbox">
          <input
            className="picker-search"
            placeholder="Search…"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            onInput={(e) => e.stopPropagation()}
            autoFocus
          />
          <div className="picker-list">
            {filtered.map((c) => (
              <div
                key={c.iso2}
                role="option"
                aria-selected={c.dialCode === value}
                className={`picker-option${c.dialCode === value ? ' selected' : ''}`}
                onMouseDown={() => { onChange(c.dialCode); setOpen(false); setSearch(''); }}
              >
                <span className="picker-flag">{countryFlag(c.iso2)}</span>
                <span className="picker-code">{c.dialCode}</span>
                <span className="picker-name">{c.name}</span>
              </div>
            ))}
          </div>
        </div>
      )}
    </div>
  );
}

// ── CountrySelect ───────────────────────────────────────────────────────────
function CountrySelect({ value, onChange }: { value: string; onChange: (iso2: string) => void }) {
  const [open, setOpen] = useState(false);
  const [search, setSearch] = useState('');
  const ref = useRef<HTMLDivElement>(null);

  useEffect(() => {
    if (!open) return;
    const handler = (e: MouseEvent) => {
      if (ref.current && !ref.current.contains(e.target as Node)) setOpen(false);
    };
    document.addEventListener('mousedown', handler);
    return () => document.removeEventListener('mousedown', handler);
  }, [open]);

  const filtered = useMemo(() => {
    const q = search.toLowerCase();
    return COUNTRIES.filter((c) => c.name.toLowerCase().includes(q));
  }, [search]);

  const selected = COUNTRIES.find((c) => c.iso2 === value);

  return (
    <div className="picker-wrap country-picker-wrap" ref={ref}>
      <button
        type="button"
        className="picker-trigger country-trigger"
        onClick={() => setOpen((v) => !v)}
        aria-haspopup="listbox"
        aria-expanded={open}
      >
        {selected ? (
          <>
            <span className="picker-flag">{countryFlag(selected.iso2)}</span>
            <span className="picker-country-name">{selected.name}</span>
          </>
        ) : (
          <span className="picker-placeholder">Select country</span>
        )}
        <span className="picker-caret">▾</span>
      </button>
      {open && (
        <div className="picker-dropdown picker-dropdown-full" role="listbox">
          <input
            className="picker-search"
            placeholder="Search country…"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            onInput={(e) => e.stopPropagation()}
            autoFocus
          />
          <div className="picker-list">
            {filtered.map((c) => (
              <div
                key={c.iso2}
                role="option"
                aria-selected={c.iso2 === value}
                className={`picker-option${c.iso2 === value ? ' selected' : ''}`}
                onMouseDown={() => { onChange(c.iso2); setOpen(false); setSearch(''); }}
              >
                <span className="picker-flag">{countryFlag(c.iso2)}</span>
                <span className="picker-name">{c.name}</span>
              </div>
            ))}
          </div>
        </div>
      )}
    </div>
  );
}

// ── Register page ───────────────────────────────────────────────────────────
export default function RegisterPage() {
  const router = useRouter();
  const [kind, setKind] = useState<Kind>('new_company');
  // Shown when saving a new registration takes longer than 15 s (Laravel is still emailing the administrators).
  const [slowSave, setSlowSave] = useState(false);

  // Form fields
  const [name, setName] = useState('');
  const [username, setUsername] = useState('');
  const [company, setCompany] = useState('');
  const [email, setEmail] = useState('');
  const [dialCode, setDialCode] = useState('+966');
  const [localPhone, setLocalPhone] = useState('');
  const [countryIso2, setCountryIso2] = useState('');
  const [address, setAddress] = useState('');
  const [city, setCity] = useState('');
  const [language, setLanguage] = useState<'en' | 'ar'>('en');
  const [applicantName, setApplicantName] = useState('');
  const [applicantAddress, setApplicantAddress] = useState('');
  const [representativeName, setRepresentativeName] = useState('');
  const [representativeTitle, setRepresentativeTitle] = useState('');
  const [password, setPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [shown, setShown] = useState(false);
  const [busy, setBusy] = useState(false);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [formError, setFormError] = useState('');
  const requestPending = useRef(false);

  // Invitation flow
  const [verifyOpen, setVerifyOpen] = useState(false);
  const [verifyError, setVerifyError] = useState('');
  const [inviteEmail, setInviteEmail] = useState('');
  const [inviteCode, setInviteCode] = useState('');
  const [verifyBusy, setVerifyBusy] = useState(false);
  const [verified, setVerified] = useState<Company | null>(null);
  const [claimId, setClaimId] = useState('');

  // Suppress dial-code auto-sync after manual selection
  const [dialManuallySet, setDialManuallySet] = useState(false);

  // Restore invitation state if redirected from invitation link
  useEffect(() => {
    if (new URLSearchParams(window.location.search).get('invited') !== '1') return;
    try {
      const stored = JSON.parse(
        safeSessionStorage.get('aipt-registration-invitation') || 'null'
      ) as StoredInvitation | null;
      if (!stored?.claim_id || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(stored.email) || !stored.company?.id)
        throw Error();
      setKind('existing_company');
      setInviteEmail(stored.email);
      setEmail(stored.email);
      setCompany(stored.company.company_name);
      setVerified(stored.company);
      setClaimId(stored.claim_id);
      safeSessionStorage.remove('aipt-registration-invitation');
    } catch {
      setFormError('Your verified invitation session is missing or expired. Open the invitation link again.');
    }
  }, []);

  // Auto-sync dial code when country changes (unless user has manually picked a dial code)
  const handleCountryChange = (iso2: string) => {
    setCountryIso2(iso2);
    clearErrors('country');
    if (!dialManuallySet) {
      const c = COUNTRIES.find((x) => x.iso2 === iso2);
      if (c) setDialCode(c.dialCode);
    }
  };

  const handleDialCodeChange = (code: string) => {
    setDialCode(code);
    setDialManuallySet(true);
    clearErrors('localPhone');
  };

  /** Removes the errors of a field the user is editing (the rest stay until the next submit). */
  const clearErrors = (...keys: string[]) => {
    setFieldErrors((prev) => {
      if (!keys.some((key) => key in prev)) return prev;
      const next = { ...prev };
      for (const key of keys) delete next[key];
      return next;
    });
  };

  /** Form-level input listener: clears the errors named in the edited control's closest `data-error-key` (comma list). */
  const clearEditedField = (event: FormEvent<HTMLFormElement>) => {
    const keys = (event.target as HTMLElement).closest('[data-error-key]')?.getAttribute('data-error-key');
    if (keys) clearErrors(...keys.split(','));
  };

  // Password strength
  const checks = useMemo(
    () => [
      ...passwordRuleChecks(password),
      Boolean(password) && !passwordContainsPersonalInfo(password, name, email),
    ],
    [name, email, password]
  );

  const choose = (next: Kind) => {
    setKind(next);
    setFormError('');
    setFieldErrors({});
    setVerified(null);
    setClaimId('');
    if (next === 'existing_company') {
      setInviteEmail(email);
      setVerifyError('');
      setVerifyOpen(true);
    } else {
      setCompany('');
    }
  };

  const verify = async (e: FormEvent) => {
    e.preventDefault();
    if (verifyBusy) return;
    setVerifyError('');
    const mail = inviteEmail.trim().toLowerCase();
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(mail) || inviteCode.trim().length < 32) {
      setVerifyError('Enter the invited email and complete invitation code.');
      return;
    }
    try {
      setVerifyBusy(true);
      const response = await fetchSupabaseFunction('company-registration', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'verify_invitation', email: mail, invitation_code: inviteCode.trim() }),
      });
      const body = await response.json().catch(() => ({}));
      if (!response.ok || !body.verified) {
        setVerifyError(typeof body.error === 'string' && body.error ? body.error : 'Invitation verification failed.');
        return;
      }
      setEmail(body.email);
      setInviteEmail(body.email);
      setCompany(body.company.company_name);
      setVerified(body.company);
      setClaimId(body.claim_id);
      setFormError('');
      setVerifyOpen(false);
    } catch {
      // Network failure or timeout: never show the browser's raw error text.
      setVerifyError(VERIFY_NETWORK_ERROR);
    } finally {
      setVerifyBusy(false);
    }
  };

  /**
   * Shows every error at once: each field is outlined in red with its message, errors for fields this tab does not
   * show are listed in the form message (so nothing is hidden), and the first highlighted field is scrolled into view
   * and gets the cursor (a picker without a text box gets its button).
   */
  const showErrors = (errs: Record<string, string>, message = CHECK_FIELDS) => {
    setFieldErrors(errs);
    const unshown = Object.entries(errs).filter(([key]) => !SHOWN_ERRORS[kind].includes(key)).map(([, text]) => text);
    setFormError([message, ...unshown].join(' '));
    requestAnimationFrame(() => {
      const field = document.querySelector('.register-form .field.invalid');
      field?.scrollIntoView({ behavior: 'smooth', block: 'center' });
      const control = field?.querySelector<HTMLElement>('input, textarea, select') ?? field?.querySelector<HTMLElement>('button');
      control?.focus({ preventScroll: true });
    });
  };

  /** One registration at a time (a fast double click must not send two requests). */
  const submit = async (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    if (requestPending.current) return;
    requestPending.current = true;
    try {
      await register();
    } finally {
      requestPending.current = false;
    }
  };

  const register = async () => {
    setFormError('');
    setFieldErrors({});

    // Build E.164 phone from dial code + local digits
    // Local trunk prefix: "0501234567" with +966 is +966501234567 (leading zeros are not part of E.164).
    const rawLocal = localPhone.trim().replace(/[\s()\-]/g, '').replace(/^0+/, '');
    const e164Phone = dialCode + rawLocal;

    // Check every field in one pass so all problems show together.
    const errs: Record<string, string> = {};
    const add = (key: string, text: string) => { errs[key] ??= text; };

    const parsed = schema.safeParse({
      fullName: name.trim(),
      companyName: company.trim(),
      email: email.trim().toLowerCase(),
      dialCode,
      localPhone: localPhone.trim(),
      country: countryIso2,
      address: address.trim(),
    });
    if (!parsed.success) for (const issue of parsed.error.issues) add(String(issue.path[0]), issue.message);

    if (!E164.test(e164Phone)) add('localPhone', 'Enter a valid phone number (digits only after the country code).');

    if (kind === 'new_company') {
      // Login username (Laravel checks that it is unique): 3–64 characters so it can be used on /login.
      if (!STAFF_USERNAME.test(username.trim().toLowerCase())) add('username', username.trim() ? STAFF_USERNAME_HINT : 'Choose a username.');

      // Laravel portal_clients profile + Power of Attorney fields
      const extra = newClientSchema.safeParse({
        city: city.trim(),
        language,
        applicantName: applicantName.trim(),
        applicantAddress: applicantAddress.trim(),
        representativeName: representativeName.trim(),
        representativeTitle: representativeTitle.trim(),
      });
      if (!extra.success) for (const issue of extra.error.issues) add(String(issue.path[0]), issue.message);
    }

    // Both tabs: the password must be typed twice.
    if (!confirmPassword) add('confirmPassword', 'Re-enter your password.');
    else if (password !== confirmPassword) add('confirmPassword', 'Passwords do not match.');

    if (!checks.every(Boolean)) add('password', 'Meet all the password rules below.');

    if (Object.keys(errs).length) {
      showErrors(errs);
      return;
    }

    // Invitation state check
    if (
      kind === 'existing_company' &&
      (!verified || !claimId || email.trim().toLowerCase() !== inviteEmail.trim().toLowerCase())
    ) {
      setVerifyError('Verify your invitation again before registering.');
      setVerifyOpen(true);
      return;
    }

    // New clients register in Laravel (the client portal's source of truth); staff approve them there.
    if (kind === 'new_company') {
      const countryObj = COUNTRIES.find((c) => c.iso2 === countryIso2);
      const slowTimer = window.setTimeout(() => setSlowSave(true), 15_000);
      try {
        setBusy(true);
        const response = await fetch('/api/auth/client-register', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            username: username.trim(),
            email: email.trim().toLowerCase(),
            password,
            confirmPassword,
            contactPerson: name.trim(),
            companyName: company.trim(),
            phone: e164Phone,
            country: countryObj?.name ?? countryIso2,
            city: city.trim(),
            address: address.trim(),
            language,
            applicantName: applicantName.trim(),
            applicantAddress: applicantAddress.trim(),
            representativeName: representativeName.trim(),
            representativeTitle: representativeTitle.trim(),
          }),
        });
        const body = await response.json().catch(() => ({}));
        if (response.ok && body.ok) {
          safeSessionStorage.set('aipt-auth-message', REGISTERED_MESSAGE);
          router.replace('/login');
          return;
        }
        const serverFields = body.fields && typeof body.fields === 'object'
          ? Object.fromEntries(Object.entries(body.fields as Record<string, unknown>).filter((entry): entry is [string, string] => typeof entry[1] === 'string'))
          : {};
        if (Object.keys(serverFields).length) showErrors(serverFields, body.error || CHECK_FIELDS);
        else setFormError(body.error || 'Unable to create your account.');
      } catch {
        setFormError(REGISTER_NETWORK_ERROR);
      } finally {
        window.clearTimeout(slowTimer);
        setSlowSave(false);
        setBusy(false);
      }
      return;
    }

    const supabase = getSupabaseBrowserClient();
    if (!supabase) { setFormError('Supabase is not configured.'); return; }

    let accountCreated = false;
    try {
      setBusy(true);
      const countryObj = COUNTRIES.find((c) => c.iso2 === countryIso2);
      const metadata: Record<string, string> = {
        full_name: name.trim(),
        company_name: company.trim(),
        phone: e164Phone,
        country: countryObj?.name ?? countryIso2,
        address: address.trim(),
        registration_type: kind,
      };
      if (kind === 'existing_company') metadata.registration_claim_id = claimId;

      const { data, error: signupError } = await supabase.auth.signUp({
        email: email.trim().toLowerCase(),
        password,
        options: { data: metadata },
      });

      if (signupError) { setFormError(authError(signupError)); return; }
      if (!data.user) { setFormError('Registration could not be completed. Please try again.'); return; }
      accountCreated = true;
      if (data.session) await supabase.auth.signOut();
      safeSessionStorage.set('aipt-auth-message', REGISTERED_MESSAGE);
      router.replace('/login');
    } catch {
      if (accountCreated) {
        await supabase.auth.signOut().catch(() => undefined);
        safeSessionStorage.set('aipt-auth-message', 'Your account was created. Please log in after administrator approval.');
        router.replace('/login');
      } else {
        setFormError(REGISTER_NETWORK_ERROR);
      }
    } finally {
      setBusy(false);
    }
  };

  return (
    <main className="auth-page auth-centered register-page">
      <AuthCard>
        <form className="login-form register-form" onSubmit={submit} onInput={clearEditedField} noValidate>
          <header>
            <h1>Create Your Account</h1>
            <p>Join AIP&T to manage your intellectual property with confidence.</p>
          </header>

          <div className="registration-tabs" role="tablist">
            <button type="button" role="tab" aria-selected={kind === 'new_company'} className={kind === 'new_company' ? 'active' : ''} onClick={() => choose('new_company')}>New Client</button>
            <button type="button" role="tab" aria-selected={kind === 'existing_company'} className={kind === 'existing_company' ? 'active' : ''} onClick={() => choose('existing_company')}>Existing Client</button>
          </div>

          {verified && (
            <div className="company-verified" role="status">
              <b>{verified.company_name}</b> verified. Continue as Client #{verified.assigned_id}.
            </div>
          )}

          <Field label={kind === 'new_company' ? 'Contact Person' : 'Full Name'} errorKey="fullName,contactPerson" error={fieldErrors.fullName ?? fieldErrors.contactPerson}>
            <input placeholder={kind === 'new_company' ? 'Enter the contact person’s full name' : 'Enter your full name'} autoComplete="name" value={name} onChange={(e) => setName(e.target.value)} maxLength={255} required />
          </Field>

          {kind === 'new_company' && (
            <Field label="Username" errorKey="username" error={fieldErrors.username}>
              <input placeholder="Choose a username" autoComplete="username" autoCapitalize="none" spellCheck={false} value={username} onChange={(e) => setUsername(e.target.value)} maxLength={255} required />
            </Field>
          )}

          <Field label="Company Name" errorKey="companyName" error={fieldErrors.companyName}>
            <input placeholder="Enter your company name" autoComplete="organization" value={company} onChange={(e) => setCompany(e.target.value)} readOnly={kind === 'existing_company'} maxLength={255} required />
          </Field>

          <Field label="Email Address" errorKey="email" error={fieldErrors.email}>
            <input type="email" placeholder="you@company.com" autoComplete="email" value={email} onChange={(e) => setEmail(e.target.value)} readOnly={kind === 'existing_company' && Boolean(verified)} maxLength={255} required />
          </Field>

          <label className="register-field" data-error-key="localPhone">
            <span>Phone Number <em>*</em></span>
            <div className={`field phone-field${fieldErrors.localPhone ? ' invalid' : ''}`}>
              <DialCodePicker value={dialCode} onChange={handleDialCodeChange} />
              <input
                type="tel"
                placeholder="50 123 4567"
                autoComplete="tel-national"
                value={localPhone}
                onChange={(e) => setLocalPhone(e.target.value)}
                aria-invalid={fieldErrors.localPhone ? true : undefined}
                aria-describedby={fieldErrors.localPhone ? 'localPhone-error' : undefined}
                required
              />
            </div>
            {fieldErrors.localPhone && <span className="field-error" id="localPhone-error">{fieldErrors.localPhone}</span>}
          </label>

          <label className="register-field" data-error-key="country">
            <span>Country <em>*</em></span>
            <div className={`field${fieldErrors.country ? ' invalid' : ''}`}>
              <CountrySelect value={countryIso2} onChange={handleCountryChange} />
            </div>
            {fieldErrors.country && <span className="field-error">{fieldErrors.country}</span>}
          </label>

          {kind === 'new_company' && (
            <Field label="City" errorKey="city" error={fieldErrors.city} required={false}>
              <input placeholder="Enter your city" autoComplete="address-level2" value={city} onChange={(e) => setCity(e.target.value)} maxLength={100} />
            </Field>
          )}

          <Field label="Address" errorKey="address" error={fieldErrors.address}>
            <textarea placeholder="Enter your full address (street, building, city, postal code)" autoComplete="street-address" value={address} onChange={(e) => setAddress(e.target.value)} rows={2} maxLength={500} required />
          </Field>
          <small className="address-help">Include street, building, city and postal code.</small>

          {kind === 'new_company' && (
            <>
              <Field label="Language" errorKey="language" error={fieldErrors.language}>
                <select value={language} onChange={(e) => setLanguage(e.target.value === 'ar' ? 'ar' : 'en')} required>
                  {LANGUAGES.map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}
                </select>
              </Field>

              <small className="address-help">Power of Attorney: these details are saved once and used on every Power of Attorney.</small>
              <Field label="Applicant Name" errorKey="applicantName" error={fieldErrors.applicantName}>
                <input placeholder="Enter the applicant name" autoComplete="organization" value={applicantName} onChange={(e) => setApplicantName(e.target.value)} maxLength={500} required />
              </Field>
              <Field label="Applicant Address" errorKey="applicantAddress" error={fieldErrors.applicantAddress}>
                <textarea placeholder="Enter the applicant address" value={applicantAddress} onChange={(e) => setApplicantAddress(e.target.value)} rows={2} maxLength={2000} required />
              </Field>
              <Field label="Legal Representative Name" errorKey="representativeName" error={fieldErrors.representativeName}>
                <input placeholder="Enter the legal representative name" value={representativeName} onChange={(e) => setRepresentativeName(e.target.value)} maxLength={255} required />
              </Field>
              <Field label="Title" errorKey="representativeTitle" error={fieldErrors.representativeTitle}>
                <input placeholder="Director, Manager, …" autoComplete="organization-title" value={representativeTitle} onChange={(e) => setRepresentativeTitle(e.target.value)} maxLength={255} required />
              </Field>
            </>
          )}

          <label>Password <em>*</em></label>
          <div className={`field${fieldErrors.password ? ' invalid' : ''}`} data-error-key="password">
            <input id="register-password" placeholder="Create a password" autoComplete="new-password" value={password} onChange={(e) => setPassword(e.target.value)} type={shown ? 'text' : 'password'} maxLength={255}
              aria-invalid={fieldErrors.password ? true : undefined} aria-describedby={fieldErrors.password ? 'password-error' : undefined} required />
            <button type="button" className="eye" aria-label={shown ? 'Hide password' : 'Show password'} onClick={() => setShown((v) => !v)}><EyeIcon shown={shown} /></button>
          </div>
          {fieldErrors.password && <span className="field-error" id="password-error">{fieldErrors.password}</span>}
          <ul className="password-rules">
            <li className={checks[0] ? 'pass' : ''}>At least 8 characters</li>
            <li className={checks[1] ? 'pass' : ''}>Letters, numbers and symbols</li>
            <li className={checks[2] ? 'pass' : ''}>Does not contain your name or email</li>
          </ul>

          <Field label="Confirm Password" errorKey="confirmPassword" error={fieldErrors.confirmPassword}>
            <input placeholder="Re-enter your password" autoComplete="new-password" value={confirmPassword} onChange={(e) => setConfirmPassword(e.target.value)} type={shown ? 'text' : 'password'} maxLength={255} required />
          </Field>

          <button className="primary-button" disabled={busy}>{busy ? 'Creating account...' : 'Create Account'}</button>
          {formError && <p className="trouble" role="alert">{formError}</p>}
          <p className="auth-link">Already have an account? <Link href="/login">Login</Link></p>
        </form>
      </AuthCard>

      {slowSave && (
        <div className="company-verify-backdrop">
          <div className="company-verify-modal" role="alertdialog" aria-modal="true" aria-labelledby="slow-save-title" aria-describedby="slow-save-text">
            <span>PLEASE WAIT</span>
            <h2 id="slow-save-title">Still saving your registration</h2>
            <p id="slow-save-text" aria-live="polite">This is taking a little longer than usual. Please keep this page open; it usually finishes within a few more seconds.</p>
          </div>
        </div>
      )}

      {verifyOpen && (
        <div className="company-verify-backdrop">
          <form className="company-verify-modal" onSubmit={verify} noValidate>
            <button type="button" className="company-verify-close" aria-label="Close" onClick={() => { setVerifyOpen(false); setVerifyError(''); if (!verified) setKind('new_company'); }}>×</button>
            <span>EXISTING CLIENT</span>
            <h2>Verify your company invitation</h2>
            <p>Use the exact email invited by the company administrator. Company records are never exposed through public search.</p>
            <label>Invited Email</label>
            <input type="email" value={inviteEmail} onChange={(e) => setInviteEmail(e.target.value)} required />
            <label>Invitation Code</label>
            <input value={inviteCode} onChange={(e) => setInviteCode(e.target.value)} minLength={32} autoComplete="one-time-code" required />
            {verifyError && <p className="trouble" role="alert">{verifyError}</p>}
            <button className="primary-button" disabled={verifyBusy}>{verifyBusy ? 'Verifying...' : 'Verify Company'}</button>
          </form>
        </div>
      )}
    </main>
  );
}

/**
 * `errorKey`: the fieldErrors key(s) (comma list) cleared when the user edits this field.
 * The control gets `aria-invalid` and `aria-describedby` (pointing at the error text) while there is an error.
 */
function Field({ label, children, error, errorKey, required = true }: { label: string; children: ReactNode; error?: string; errorKey: string; required?: boolean }) {
  const errorId = useId();
  const control = error && isValidElement(children)
    ? cloneElement(children as ReactElement<Record<string, unknown>>, { 'aria-invalid': true, 'aria-describedby': errorId })
    : children;
  return (
    <label className="register-field" data-error-key={errorKey}>
      <span>{label}{required && <> <em>*</em></>}</span>
      <div className={`field${error ? ' invalid' : ''}`}>{control}</div>
      {error && <span className="field-error" id={errorId}>{error}</span>}
    </label>
  );
}

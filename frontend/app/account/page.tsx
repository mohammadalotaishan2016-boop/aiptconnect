'use client';
import { useClientPermissions } from '../../src/components/ClientPermissions';
import { LOGO_RULE, LogoUploadError, uploadCompanyLogo, validateLogo } from '../../src/lib/logo-upload';
import ActionIcon from '../../src/components/ActionIcon';
import { FormEvent, ReactNode, useEffect, useRef, useState } from 'react';
import { usePathname, useRouter } from 'next/navigation';
import { fetchSupabaseFunction, getSupabaseBrowserClient } from '../../src/lib/supabase/browser';
import { loginPathFor } from '../../src/lib/auth/role-routing';

/** Same limits as the `account` Edge Function (backend/supabase/functions/account). */
const LIMITS = { fullName: { min: 2, max: 120 }, company: { min: 2, max: 255 }, address: { min: 3, max: 2000 } } as const;
type FieldKey = 'fullName' | 'company' | 'address' | 'logo';
type FieldErrors = Partial<Record<FieldKey, string>>;
/** Edge Function `fields` keys -> this form's fields. */
const SERVER_FIELDS: Record<string, FieldKey> = { full_name: 'fullName', company_name: 'company', address: 'address', logo: 'logo' };
const FIELD_ORDER: readonly FieldKey[] = ['logo', 'fullName', 'company', 'address'];

const LOAD_FAILED = 'Unable to load your account information. Please check your connection and refresh the page.';
const SAVE_FAILED = 'Unable to save your information. Please check your connection and try again.';

function lengthError(value: string, key: 'fullName' | 'company' | 'address', label: string): string | undefined {
  const { min, max } = LIMITS[key];
  const text = value.trim();
  const name = label[0].toUpperCase() + label.slice(1);
  if (!text) return `Enter your ${label}.`;
  if (text.length < min) return `${name} must be at least ${min} characters.`;
  if (text.length > max) return `${name} must be at most ${max} characters.`;
  return undefined;
}

/** Account settings for every signed-in user (admin: /account, client: /client-dashboard/settings). */
export default function AccountPage() {
  const router = useRouter();
  const pathname = usePathname();
  const isClient = pathname.startsWith('/client-dashboard');
  const { can } = useClientPermissions('settings');
  const canEdit = !isClient || can('edit');
  const pending = useRef(false);
  const inputs = useRef<Partial<Record<FieldKey, HTMLInputElement | HTMLTextAreaElement | null>>>({});

  const [loaded, setLoaded] = useState(false);
  const [email, setEmail] = useState('');
  const [fullName, setFullName] = useState('');
  const [company, setCompany] = useState('');
  /** Clients see the company name read-only; administrators change it (user decision, 2026-12-22). */
  const [companyEditable, setCompanyEditable] = useState(!isClient);
  const [address, setAddress] = useState('');
  const [logo, setLogo] = useState('');
  const [logoFile, setLogoFile] = useState<File | null>(null);
  const [submitted, setSubmitted] = useState(false);
  const [serverErrors, setServerErrors] = useState<FieldErrors>({});
  const [logoError, setLogoError] = useState('');
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    const load = async () => {
      try {
        const supabase = getSupabaseBrowserClient();
        if (!supabase) { setError(LOAD_FAILED); return; }
        const { data: { session } } = await supabase.auth.getSession();
        if (!session) { router.replace(loginPathFor(pathname)); return; }
        const response = await fetchSupabaseFunction('account', { headers: { Authorization: `Bearer ${session.access_token}` } });
        const body = await response.json().catch(() => ({}));
        if (!response.ok) { setError(typeof body.error === 'string' && body.error ? body.error : LOAD_FAILED); return; }
        setEmail(body.email || '');
        setFullName(body.full_name || '');
        setCompany(body.company_name || '');
        setAddress(body.address || '');
        setLogo(body.logo_url || '');
        setCompanyEditable(typeof body.company_editable === 'boolean' ? body.company_editable : !isClient);
        setLoaded(true);
      } catch {
        setError(LOAD_FAILED);
      }
    };
    void load();
  }, [router, pathname, isClient]);

  /** Every field's error at once (same rules as the server). */
  const validate = (): FieldErrors => {
    const found: FieldErrors = {};
    const nameError = lengthError(fullName, 'fullName', 'full name');
    if (nameError) found.fullName = nameError;
    // Staff: company name is optional (user decision, 2026-12-22); when given it must fit the limits.
    if (companyEditable && company.trim()) {
      const companyError = lengthError(company, 'company', 'company name');
      if (companyError) found.company = companyError;
    }
    const addressError = lengthError(address, 'address', 'address');
    if (addressError) found.address = addressError;
    return found;
  };
  const errors: FieldErrors = { ...serverErrors, ...(submitted ? validate() : {}), ...(logoError ? { logo: logoError } : {}) };

  /** Editing a field clears its server error and the "updated" message. */
  const edited = (key: FieldKey) => {
    setNotice('');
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

  const save = async (event: FormEvent) => {
    event.preventDefault();
    if (pending.current || !loaded || !canEdit) return;
    setSubmitted(true);
    setServerErrors({});
    setError('');
    setNotice('');
    const found = validate();
    if (logoError) found.logo = logoError;
    if (Object.keys(found).length) { focusFirst(found); return; }

    pending.current = true;
    setSaving(true);
    try {
      const supabase = getSupabaseBrowserClient();
      const session = supabase ? (await supabase.auth.getSession()).data.session : null;
      if (!session) { router.replace(loginPathFor(pathname)); return; }
      let logoKey: string | undefined;
      if (logoFile) {
        try {
          logoKey = await uploadCompanyLogo(logoFile, session.access_token);
        } catch (cause) {
          if (!(cause instanceof LogoUploadError)) throw cause;
          setLogoError(cause.message);
          focusFirst({ logo: cause.message });
          return;
        }
      }
      const response = await fetchSupabaseFunction('account', {
        method: 'PUT',
        headers: { Authorization: `Bearer ${session.access_token}`, 'Content-Type': 'application/json' },
        body: JSON.stringify({ full_name: fullName.trim(), company_name: company.trim(), address: address.trim(), logo_key: logoKey }),
      });
      const body = await response.json().catch(() => ({}));
      if (!response.ok) {
        const fromServer: FieldErrors = {};
        if (body.fields && typeof body.fields === 'object') {
          for (const [field, message] of Object.entries(body.fields as Record<string, unknown>)) {
            const key = SERVER_FIELDS[field];
            if (key && typeof message === 'string' && message) fromServer[key] ??= message;
          }
        }
        setServerErrors(fromServer);
        if (Object.keys(fromServer).length) focusFirst(fromServer);
        else setError(typeof body.error === 'string' && body.error ? body.error : SAVE_FAILED);
        return;
      }
      setFullName(body.full_name ?? fullName.trim());
      setCompany(body.company_name ?? company.trim());
      setAddress(body.address ?? address.trim());
      setLogo(body.logo_url || logo);
      setLogoFile(null);
      setSubmitted(false);
      setNotice('Information updated.');
    } catch {
      setError(SAVE_FAILED);
    } finally {
      pending.current = false;
      setSaving(false);
    }
  };

  const chooseLogo = (file: File | null) => {
    setLogoFile(null);
    setLogoError('');
    setNotice('');
    if (!file) return;
    try {
      validateLogo(file);
      setLogoFile(file);
    } catch {
      setLogoError(LOGO_RULE);
    }
  };

  /** aria + ref + loading placeholder for one field. */
  const control = (key: FieldKey) => ({
    ref: (element: HTMLInputElement | HTMLTextAreaElement | null) => { inputs.current[key] = element; },
    'aria-invalid': errors[key] ? true : undefined,
    'aria-describedby': errors[key] ? `account-${key}-error` : undefined,
    'aria-busy': !loaded || undefined,
    className: loaded ? undefined : 'skeleton',
  });
  const fieldError = (key: FieldKey): ReactNode => errors[key] && <small className="account-field-error" id={`account-${key}-error`}>{errors[key]}</small>;
  const locked = !loaded || !canEdit;

  return <main className="account-page"><section className="account-modal" aria-labelledby="account-title">
    <header><div><span>{isClient ? 'CLIENT ACCOUNT' : 'ADMIN ACCOUNT'}</span><h1 id="account-title">Account settings</h1><p>Manage your profile and organization details.</p></div><button type="button" aria-label="Close" onClick={() => router.back()}>×</button></header>
    <form onSubmit={save} noValidate>
      <div className="account-logo-field">
        {logo ? <img src={logo} alt="Current organization logo" /> : <b>{company.slice(0, 1).toUpperCase() || 'A'}</b>}
        <label>Logo
          <input {...control('logo')} className={undefined} disabled={locked} type="file" accept="image/png,image/jpeg,image/webp" onChange={(event) => chooseLogo(event.target.files?.[0] ?? null)} />
          <small>PNG, JPG, or WEBP · 2 MB maximum</small>
          {logoFile && <small>{logoFile.name} selected</small>}
          {fieldError('logo')}
        </label>
      </div>
      <div className="account-form-grid">
        <label>Full name
          <input {...control('fullName')} readOnly={locked} maxLength={LIMITS.fullName.max} autoComplete="name" value={fullName} onChange={(event) => { setFullName(event.target.value); edited('fullName'); }} />
          {fieldError('fullName')}
        </label>
        <label>{companyEditable ? 'Company (optional)' : 'Company'}
          <input {...control('company')} readOnly={locked || !companyEditable} maxLength={LIMITS.company.max} autoComplete="organization" value={company} onChange={(event) => { setCompany(event.target.value); edited('company'); }} />
          {!companyEditable && loaded && <small className="account-field-hint">Managed by AIP&amp;T. Contact your administrator to change it.</small>}
          {fieldError('company')}
        </label>
        <label>Email
          <input value={email} readOnly aria-readonly="true" className={loaded ? undefined : 'skeleton'} />
        </label>
        <label className="account-address">Address
          <textarea {...control('address')} readOnly={locked} maxLength={LIMITS.address.max} autoComplete="street-address" value={address} onChange={(event) => { setAddress(event.target.value); edited('address'); }} rows={3} />
          {fieldError('address')}
        </label>
      </div>
      {isClient && loaded && !canEdit && <p className="client-notice" role="status">You can view these details. Contact your administrator to change them.</p>}
      {error && <p className="client-error" role="alert">{error}</p>}
      {notice && <p className="client-notice" role="status">{notice}</p>}
      <footer>
        <button type="button" onClick={() => router.back()} disabled={saving} data-action="cancel" title="Cancel"><ActionIcon name="cancel" /><span className="aipt-action-label">Cancel</span></button>
        <button className="account-save" disabled={saving || locked} data-action="update" title="Save information"><ActionIcon name="update" /><span className="aipt-action-label">{saving ? 'Saving...' : 'Save information'}</span></button>
      </footer>
    </form>
  </section></main>;
}

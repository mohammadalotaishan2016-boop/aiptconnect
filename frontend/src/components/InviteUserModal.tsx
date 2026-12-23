'use client';

import { FormEvent, useEffect, useMemo, useState } from 'react';
import ActionIcon from './ActionIcon';
import { fetchSupabaseFunction, getSupabaseBrowserClient } from '../lib/supabase/browser';

type CompanyOption = { id: string; company_name: string };
/** L5a: an approved Laravel registration to invite (email fixed, role client, result reported to Laravel). */
export type InviteRegistration = { id: number; email: string; reference: string; companyName: string; contactPerson?: string };
type Props = { onClose: () => void; onSent: (message: string) => void; registration?: InviteRegistration };

const MESSAGE_LIMIT = 1000;

/** Default invitation message (editable). Uses the invitee's name and company when known. */
function defaultMessage(contactPerson: string, company: string): string {
  return `Hello ${contactPerson.trim() || 'there'},

You have been invited to join the AIAPAIT Client Portal${company.trim() ? ` for ${company.trim()}` : ''}.

Please open the link in this email to verify your invitation and set your password. Your account will be linked to your company once you finish.

Best regards,
AIAPAIT Administration Team`;
}

const normalize = (value: string) => value.trim().toLowerCase();

export default function InviteUserModal({ onClose, onSent, registration }: Props) {
  const [email, setEmail] = useState(registration?.email ?? '');
  const [role, setRole] = useState<'administrator' | 'client'>('client');
  const [companyId, setCompanyId] = useState('');
  const [companySearch, setCompanySearch] = useState('');
  const [maxDevices, setMaxDevices] = useState(1);
  const [invitationMessage, setInvitationMessage] = useState(() =>
    defaultMessage(registration?.contactPerson ?? '', registration?.companyName ?? ''));
  const [messageEdited, setMessageEdited] = useState(false);
  const [companies, setCompanies] = useState<CompanyOption[]>([]);
  const [companiesLoading, setCompaniesLoading] = useState(false);
  const [sending, setSending] = useState(false);
  const [error, setError] = useState('');
  // From a registration: does its company already exist in AIPTConnect (exact name), and how many accounts use it.
  const [companyPreview, setCompanyPreview] = useState<{ company_exists: boolean; company_users: number } | null>(null);
  const [previewError, setPreviewError] = useState('');

  useEffect(() => {
    if (!registration) return;
    let cancelled = false;
    void (async () => {
      try {
        const res = await fetch(`/api/admin/laravel-registrations/${registration.id}/invite`, { cache: 'no-store' });
        const body = await res.json().catch(() => ({}));
        if (!res.ok) throw Error(body.error || 'Unable to check the company.');
        if (!cancelled) setCompanyPreview({ company_exists: Boolean(body.company_exists), company_users: Number(body.company_users) || 0 });
      } catch (cause) {
        if (!cancelled) setPreviewError(cause instanceof Error ? cause.message : 'Unable to check the company.');
      }
    })();
    return () => { cancelled = true; };
  }, [registration]);

  // Invite User (no registration): the administrator picks the company the account is linked to. From a registration
  // the company is the registration's own; the server matches it by name or creates it once.
  useEffect(() => {
    if (role !== 'client' || registration) return;
    setCompaniesLoading(true);
    void (async () => {
      try {
        const supabase = getSupabaseBrowserClient();
        const { data: { session } } = supabase
          ? await supabase.auth.getSession()
          : { data: { session: null } };
        if (!session) throw Error('Your session has ended. Please sign in again.');
        const res = await fetchSupabaseFunction('clients', {
          headers: { Authorization: `Bearer ${session.access_token}` },
        });
        const body = await res.json().catch(() => ({}));
        if (!res.ok) throw Error(body.error || 'Unable to load companies.');
        const rows = ((Array.isArray(body) ? body : (body.data ?? [])) as CompanyOption[])
          .filter((c) => c.company_name)
          .sort((a, b) => a.company_name.localeCompare(b.company_name));
        setCompanies(rows);
      } catch (cause) {
        setError(cause instanceof Error ? cause.message : 'Unable to load companies.');
      } finally {
        setCompaniesLoading(false);
      }
    })();
  }, [role, registration]);

  const needsCompany = role === 'client' && !registration;
  const selectedCompany = companies.find((c) => c.id === companyId) ?? null;
  const filteredCompanies = useMemo(() => {
    const term = normalize(companySearch);
    const list = term ? companies.filter((c) => normalize(c.company_name).includes(term)) : companies;
    // Keep the selected company visible even when it does not match the search.
    return selectedCompany && !list.includes(selectedCompany) ? [selectedCompany, ...list] : list;
  }, [companies, companySearch, selectedCompany]);

  const chooseCompany = (id: string) => {
    setCompanyId(id);
    // Keep the default message in step with the chosen company until the administrator edits it.
    if (!messageEdited) setInvitationMessage(defaultMessage('', companies.find((c) => c.id === id)?.company_name ?? ''));
  };

  const submit = async (event: FormEvent) => {
    event.preventDefault();
    setError('');
    if (needsCompany && !companyId) { setError('Please choose the company for this account.'); return; }
    setSending(true);
    try {
      const payload: Record<string, unknown> = registration
        ? { max_devices: maxDevices }
        : { email: email.trim(), role, max_devices: maxDevices };
      if (needsCompany) payload.client_id = companyId;
      if (invitationMessage.trim()) payload.invitation_message = invitationMessage.trim();
      const url = registration ? `/api/admin/laravel-registrations/${registration.id}/invite` : '/api/invitation/create';
      const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      const body = await res.json().catch(() => ({}));
      if (!res.ok) {
        setError(body.error ?? 'Unable to send invitation.');
        return;
      }
      const message = registration && typeof body.message === 'string' ? body.message : body.email_delivered === false
        ? `Invitation created for ${email.trim()} but the email could not be delivered. Check SES configuration.`
        : `Invitation sent to ${email.trim()}.`;
      onSent(message);
      onClose();
    } catch {
      setError('Unable to reach the service. Check your connection.');
    } finally {
      setSending(false);
    }
  };


  return (
    <div className="client-modal-backdrop modal-layer-top" onMouseDown={() => !sending && onClose()}>
      <section
        className="client-modal invite-client-modal invite-user-modal"
        onMouseDown={(e) => e.stopPropagation()}
        role="dialog"
        aria-modal="true"
        aria-labelledby="invite-user-title"
      >
        <form onSubmit={(e) => void submit(e)}>
          <header className="client-modal-heading">
            <div>
              <span className="modal-kicker">INVITATION</span>
              <h2 id="invite-user-title">{registration || role === 'client' ? 'Invite client' : 'Invite administrator'}</h2>
              <p>
                {registration
                  ? 'This registration is approved. Send the AIAPAIT Client Portal invitation; the client sets their own password from the email.'
                  : 'Create a pre-approved account. The invited user sets their password from the invitation email.'}
              </p>
            </div>
            <button type="button" className="modal-close" onClick={onClose} disabled={sending} aria-label="Close">×</button>
          </header>

          {registration && (
            <dl className="invite-summary" aria-label="Invitation details">
              <div><dt>Registration No.</dt><dd>{registration.reference}</dd></div>
              {registration.contactPerson && <div><dt>Contact person</dt><dd>{registration.contactPerson}</dd></div>}
              <div><dt>Email</dt><dd>{registration.email}</dd></div>
              <div><dt>Company</dt><dd>{registration.companyName || '-'}</dd></div>
            </dl>
          )}

          <div className="invite-client-fields">
            {!registration && (
              <label>
                <span>Email address <em>*</em></span>
                <input
                  type="email"
                  required
                  maxLength={320}
                  autoFocus
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  placeholder="user@example.com"
                  disabled={sending}
                />
              </label>
            )}

            <div className="invite-field-row">
              <label>
                <span>Role <em>*</em></span>
                <select
                  value={role}
                  onChange={(e) => setRole(e.target.value as 'administrator' | 'client')}
                  disabled={sending || Boolean(registration)}
                >
                  <option value="client">Client</option>
                  <option value="administrator">Administrator</option>
                </select>
              </label>
              <label>
                <span>Max devices</span>
                <input
                  type="number"
                  min={1}
                  max={10}
                  value={maxDevices}
                  onChange={(e) => setMaxDevices(Math.min(10, Math.max(1, Number(e.target.value))))}
                  disabled={sending}
                />
              </label>
            </div>

            {role === 'client' && (
              <div className="invite-company-field">
                <span className="invite-field-label" id="invite-company-label">Company <em>*</em></span>
                {registration ? (
                  <>
                    <div className="invite-company-selected" aria-labelledby="invite-company-label">
                      <span><ActionIcon name="approve" /> {registration.companyName || '-'}</span>
                    </div>
                    {!companyPreview && !previewError && <span className="skeleton invite-preview-skeleton" aria-label="Checking the company" />}
                    {previewError && <small role="status">{previewError} The company is still checked when you send.</small>}
                    {companyPreview && !companyPreview.company_exists && (
                      <small>New company: it will be added to Tenants when you send the invitation.</small>
                    )}
                    {companyPreview?.company_exists && (
                      <p className="invite-company-note invite-company-existing" role="alert">
                        <b>Existing tenant:</b> {companyPreview.company_users} {companyPreview.company_users === 1 ? 'user' : 'users'}.
                        This account will join that company and see its data. Check that the client really belongs to it before sending.
                      </p>
                    )}
                  </>
                ) : companiesLoading ? (
                  <span className="skeleton invite-company-skeleton" aria-label="Loading companies" />
                ) : (
                  <>
                    <input
                      type="search"
                      aria-label="Search companies"
                      placeholder="Search companies..."
                      maxLength={100}
                      value={companySearch}
                      onChange={(e) => setCompanySearch(e.target.value)}
                      disabled={sending || !companies.length}
                    />
                    <select
                      aria-labelledby="invite-company-label"
                      value={companyId}
                      onChange={(e) => chooseCompany(e.target.value)}
                      required
                      disabled={sending || !companies.length}
                    >
                      <option value="">{companies.length ? 'Select company' : 'No companies available'}</option>
                      {filteredCompanies.map((c) => (
                        <option key={c.id} value={c.id}>{c.company_name}</option>
                      ))}
                    </select>
                    {companySearch && !filteredCompanies.length && <small>No companies match “{companySearch}”.</small>}
                  </>
                )}
              </div>
            )}

            <label>
              <span className="invite-message-label">
                Invitation message
                <small aria-live="polite">{invitationMessage.length}/{MESSAGE_LIMIT}</small>
              </span>
              <textarea
                rows={9}
                maxLength={MESSAGE_LIMIT}
                value={invitationMessage}
                onChange={(e) => { setInvitationMessage(e.target.value); setMessageEdited(true); }}
                disabled={sending}
              />
            </label>
          </div>

          {error && <p className="modal-error" role="alert">{error}</p>}

          <footer className="client-modal-footer">
            <button type="button" className="secondary" onClick={onClose} disabled={sending} data-action="cancel" title="Cancel">
              <ActionIcon name="cancel" />
              <span className="aipt-action-label">Cancel</span>
            </button>
            <button className="modal-primary" disabled={sending || !email.trim() || (needsCompany && !companyId)}>
              {sending ? 'Sending invitation...' : 'Send Invitation'}
            </button>
          </footer>
        </form>
      </section>
    </div>
  );
}

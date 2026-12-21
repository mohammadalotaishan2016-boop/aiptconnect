/**
 * Placeholder shaped like the client dashboard (header + 8 cards). Shown while the client portal code
 * (AdminAppShell) or the client's permissions (ClientPermissions) load, so the wait looks like one page.
 * Styles: `.client-dashboard-skeleton` in app/client-home.css; colors from app/client-theme.css.
 */
export default function ClientDashboardSkeleton() {
  return (
    <section className="client-dashboard-skeleton" role="status" aria-busy="true" aria-live="polite">
      <span className="client-dashboard-skeleton-label">Loading your dashboard…</span>
      <div className="client-dashboard-skeleton-header" aria-hidden="true">
        <span className="is-logo" />
        <span className="is-welcome"><span /><span /></span>
        <span className="is-pill" />
        <span className="is-pill" />
        <span className="is-avatar" />
      </div>
      <div className="client-dashboard-skeleton-panel" aria-hidden="true">
        {Array.from({ length: 8 }, (_, index) => <span key={index} className="client-dashboard-skeleton-card" />)}
      </div>
    </section>
  );
}

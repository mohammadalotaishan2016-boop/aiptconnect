'use client';
/**
 * Placeholder shaped like the client dashboard (header + 8 cards). Shown while the client portal code
 * (AdminAppShell) or the client's permissions (ClientPermissions) load, so the wait looks like one page.
 * On /client-dashboard the bouncing AIP&T logo (ClientLogoLoader) is centred over the cards.
 * With `error` it keeps the same frame and shows the message with "Try again" / "Sign out" instead of the cards.
 * Styles: `.client-dashboard-skeleton` in app/client-home.css; colors and buttons from app/client-theme.css.
 */
import { usePathname } from 'next/navigation';
import { ClientLogoLoader } from './ClientLoaders';

type ClientDashboardSkeletonProps = {
  error?: string;
  onRetry?: () => void;
  onSignOut?: () => void;
  busy?: boolean;
};

export default function ClientDashboardSkeleton({ error, onRetry, onSignOut, busy = false }: ClientDashboardSkeletonProps) {
  const pathname = usePathname();
  if (error) {
    return (
      <section className="client-dashboard-skeleton is-error">
        <SkeletonHeader />
        <div className="client-dashboard-skeleton-panel">
          <div className="client-dashboard-skeleton-message">
            <h1>We couldn&apos;t open your dashboard</h1>
            <p className="client-error" role="alert">{error}</p>
            <div className="client-dashboard-skeleton-actions">
              {onRetry && <button type="button" className="client-primary" onClick={onRetry} disabled={busy} autoFocus>Try again</button>}
              {onSignOut && <button type="button" className="client-secondary" onClick={onSignOut} disabled={busy}>Sign out</button>}
            </div>
          </div>
        </div>
      </section>
    );
  }
  return (
    <section className="client-dashboard-skeleton" role="status" aria-busy="true" aria-live="polite">
      <span className="client-dashboard-skeleton-label">Loading your dashboard…</span>
      <SkeletonHeader />
      <div className="client-dashboard-skeleton-panel" aria-hidden="true">
        {Array.from({ length: 8 }, (_, index) => <span key={index} className="client-dashboard-skeleton-card" />)}
      </div>
      {pathname === '/client-dashboard' && <ClientLogoLoader variant="overlay" />}
    </section>
  );
}

function SkeletonHeader() {
  return (
    <div className="client-dashboard-skeleton-header" aria-hidden="true">
      <span className="is-logo" />
      <span className="is-welcome"><span /><span /></span>
      <span className="is-pill" />
      <span className="is-pill" />
      <span className="is-avatar" />
    </div>
  );
}

/**
 * Client portal loading animations (client dashboard only).
 * - ClientLogoLoader: the provided AIP&T logo (public/images/aipt-loading-logo.png) with its five circles
 *   bouncing in turn. The image is not redrawn: each layer is the same PNG clipped to one circle.
 * - ClientBoxLoader: three small bouncing dots for a dashboard box while its data loads.
 * Styles: ClientLoaders.module.css (scoped). Motion stops when the user prefers reduced motion.
 */
import styles from './ClientLoaders.module.css';

const LOGO_SRC = '/images/aipt-loading-logo.png';

// Fetch the logo before it is needed (client sign-in and client pages only). Otherwise the image is only requested
// when the skeleton appears, and on a fast load the skeleton is gone before it arrives (the logo never shows).
if (typeof window !== 'undefined' && /^\/(login|client-dashboard)(\/|$)/.test(window.location.pathname)) {
  new Image().src = LOGO_SRC;
}

type ClientLogoLoaderProps = {
  /** Screen-reader text. Without it the logo is decorative (use inside an existing role="status"). */
  label?: string;
  variant?: 'overlay' | 'inline';
};

export function ClientLogoLoader({ label, variant = 'inline' }: ClientLogoLoaderProps) {
  const statusProps = label ? { role: 'status', 'aria-live': 'polite' as const } : { 'aria-hidden': true };
  return (
    <div className={variant === 'overlay' ? styles.logoOverlay : styles.logoInline} {...statusProps}>
      {label && <span className={styles.srOnly}>{label}</span>}
      <span className={styles.logo} aria-hidden="true">
        {Array.from({ length: 5 }, (_, index) => <img key={index} className={styles.logoCircle} src={LOGO_SRC} alt="" draggable={false} />)}
      </span>
    </div>
  );
}

type ClientBoxLoaderProps = {
  size?: 'regular' | 'small';
  /** Place below the centred label of a dashboard card. */
  inCard?: boolean;
};

export function ClientBoxLoader({ size = 'regular', inCard = false }: ClientBoxLoaderProps) {
  const className = [styles.dots, size === 'small' && styles.dotsSmall, inCard && styles.dotsInCard].filter(Boolean).join(' ');
  return (
    <span className={className} aria-hidden="true">
      <span className={styles.dot} />
      <span className={styles.dot} />
      <span className={styles.dot} />
    </span>
  );
}

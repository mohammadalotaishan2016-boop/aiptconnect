import type { ReactNode } from 'react';

/**
 * Centered sign-in card used by every auth page (login, register, forgot password, OTP,
 * invite, change password, waiting). Styles: app/auth-centered.css. Template: frontend/UI/login_redesign.png.
 * The page keeps its own <main className="auth-page auth-centered ..."> so modals stay outside the card.
 */
export function AuthCard({ children }: { children: ReactNode }) {
  return (
    <>
      <section className="auth-centered-card">
        <img className="auth-centered-logo" src="/images/aipt-circles-logo.svg" alt="AIP&T" width={224} height={50} />
        {children}
      </section>
      <footer className="auth-centered-footer">© 2026 AIP&amp;T. All rights reserved.</footer>
    </>
  );
}

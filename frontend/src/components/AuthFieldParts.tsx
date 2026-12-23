// Shared pieces of the centered sign-in forms (login, forgot / reset / change password). Styles: app/auth-centered.css.
import type { InputHTMLAttributes, ReactNode } from 'react';

/** A field error: headline and hint. */
export type FieldMessage = [string, string];

/** Longest value any auth form field accepts (same limit as the auth API routes and the password rules). */
export const AUTH_FIELD_MAX = 255;

type AuthFieldProps = Omit<InputHTMLAttributes<HTMLInputElement>, 'id'> & {
  id: string;
  label: string;
  error?: FieldMessage | null;
  /** Shown before the input (e.g. <EmailIcon />). */
  icon?: ReactNode;
  /** Shown after the input (e.g. the Show/Hide button). */
  trailing?: ReactNode;
  inputRef?: (element: HTMLInputElement | null) => void;
};

/**
 * Required field: label, input and its error. While there is an error the field is red and the input gets
 * `aria-invalid` and `aria-describedby` pointing at the error text (`<id>-error`).
 */
export function AuthField({ id, label, error, icon, trailing, inputRef, ...input }: AuthFieldProps) {
  const errorId = `${id}-error`;
  return (
    <>
      <label htmlFor={id}>{label} <em>*</em></label>
      <div className={`field ${error ? 'invalid' : ''}`}>
        {icon}
        <input
          id={id}
          ref={inputRef}
          maxLength={AUTH_FIELD_MAX}
          aria-invalid={error ? true : undefined}
          aria-describedby={error ? errorId : undefined}
          {...input}
        />
        {trailing}
      </div>
      {error && <FieldError id={errorId} message={error} />}
    </>
  );
}

/** Error under a field; `id` is the target of the input's `aria-describedby`. */
export function FieldError({ id, message }: { id: string; message: FieldMessage }) {
  return (
    <p className="validation" id={id}>
      <b>!</b>
      <span>
        <strong>{message[0]}</strong>
        <small>{message[1]}</small>
      </span>
    </p>
  );
}

/** Padlock icon for password fields. */
export function LockIcon() {
  return (
    <span className="field-icon">
      <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2" /><path d="M8 11V8a4 4 0 0 1 8 0v3" /></svg>
    </span>
  );
}

/** Eye icon for the show/hide password button (`.eye`): open while hidden, crossed out while shown. */
export function EyeIcon({ shown }: { shown: boolean }) {
  return shown
    ? <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 6.1A10.6 10.6 0 0 1 12 6c6 0 9.5 6 9.5 6a17.4 17.4 0 0 1-3.2 3.9M6.6 7.6A17 17 0 0 0 2.5 12S6 18 12 18a9.7 9.7 0 0 0 4.4-1M9.9 9.9a3 3 0 0 0 4.2 4.2" /></svg>
    : <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12S6 6 12 6s9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z" /><circle cx="12" cy="12" r="3" /></svg>;
}

/** Envelope icon for email fields. */
export function EmailIcon() {
  return (
    <span className="field-icon">
      <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" /><path d="m3.5 6.5 8.5 6.5 8.5-6.5" /></svg>
    </span>
  );
}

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

/** Envelope icon for email fields. */
export function EmailIcon() {
  return (
    <span className="field-icon">
      <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" /><path d="m3.5 6.5 8.5 6.5 8.5-6.5" /></svg>
    </span>
  );
}

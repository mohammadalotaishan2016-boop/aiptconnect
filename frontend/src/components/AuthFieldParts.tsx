// Shared pieces of the centered sign-in forms (login, forgot password). Styles: app/auth-centered.css.

/** A field error: headline and hint. */
export type FieldMessage = [string, string];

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

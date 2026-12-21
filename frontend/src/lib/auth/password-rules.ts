// Browser-safe: the password strength rule shown on the reset page and enforced by /api/auth/reset-password.
// Same rules as the register and change-password pages (8+ characters with letters, numbers and symbols).

export const PASSWORD_RULES = ['At least 8 characters', 'Letters, numbers and symbols'] as const;

/** One boolean per PASSWORD_RULES entry. */
export function passwordRuleChecks(password: string): boolean[] {
  return [
    password.length >= 8 && password.length <= 255,
    /[a-zA-Z]/.test(password) && /\d/.test(password) && /[^a-zA-Z\d]/.test(password),
  ];
}

export const isStrongPassword = (password: string) => passwordRuleChecks(password).every(Boolean);

export const PASSWORD_RULES_MESSAGE = 'Password must be at least 8 characters with letters, numbers and symbols.';

/**
 * True when the password contains (case-insensitive) the person's name, their full email, or the part of the email
 * before "@". Parts shorter than 3 characters are ignored so short names do not block ordinary passwords.
 * Same rule as Laravel ExternalDataController::passwordContainsPersonalInfo (registration).
 */
export function passwordContainsPersonalInfo(password: string, name: string, email: string): boolean {
  const lowered = password.toLowerCase();
  const mail = email.trim().toLowerCase();
  return [name.trim().toLowerCase(), mail, mail.split('@')[0]].some((part) => part.length >= 3 && lowered.includes(part));
}

export const PERSONAL_INFO_MESSAGE = 'Password must not contain your name or email.';

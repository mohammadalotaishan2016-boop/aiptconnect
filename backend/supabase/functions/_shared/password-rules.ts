// Server copy of frontend/src/lib/auth/password-rules.ts for Edge Functions (Deno cannot import from frontend/).
// Keep both files identical in behaviour: 8–255 characters with letters, numbers and symbols, and not containing the
// person's name, full email, or the part of the email before "@" (parts shorter than 3 characters are ignored).

export const PASSWORD_RULES_MESSAGE = "Password must be at least 8 characters with letters, numbers and symbols.";
export const PERSONAL_INFO_MESSAGE = "Password must not contain your name or email.";

export function isStrongPassword(password: string): boolean {
  return password.length >= 8 && password.length <= 255
    && /[a-zA-Z]/.test(password) && /\d/.test(password) && /[^a-zA-Z\d]/.test(password);
}

export function passwordContainsPersonalInfo(password: string, name: string, email: string): boolean {
  const lowered = password.toLowerCase();
  const mail = email.trim().toLowerCase();
  return [name.trim().toLowerCase(), mail, mail.split("@")[0]].some((part) => part.length >= 3 && lowered.includes(part));
}

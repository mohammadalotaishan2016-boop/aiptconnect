import { redirect } from 'next/navigation';

/**
 * Old email-code step (code here, then a new password on /change-password). Nothing links here any more: the reset
 * is one step on /reset-password for every account type, and /change-password now needs the current password.
 * Old bookmarks land on /reset-password (user decision 4a, 2026-12-22).
 */
export default function RecoveryOtpPage() {
  redirect('/reset-password');
}

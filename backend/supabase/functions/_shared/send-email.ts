import { sendSesEmail } from "./ses-email.ts";
import { sendSmtpEmail, smtpConfigFromEnv } from "./smtp-email.ts";

/** Sends one HTML email: SMTP when the SMTP_* secrets are set (Amazon SES SMTP), otherwise the SES API. Throws on failure. */
export async function sendEmail(message: { to: string; subject: string; html: string }): Promise<void> {
  const smtp = smtpConfigFromEnv();
  if (smtp) return await sendSmtpEmail(smtp, message);
  await sendSesEmail(message);
}

/** Runs `task` after the response is sent when the runtime supports it (Supabase EdgeRuntime.waitUntil). Never throws. */
export function runInBackground(name: string, task: () => Promise<void>): void {
  const promise = task().catch((error) => {
    console.error(JSON.stringify({ level: "error", message: `${name}_failed`, error: error instanceof Error ? error.message : "unknown" }));
  });
  const runtime = (globalThis as { EdgeRuntime?: { waitUntil?: (p: Promise<unknown>) => void } }).EdgeRuntime;
  runtime?.waitUntil?.(promise);
}

/**
 * Minimal SMTP sender for Edge Functions (implicit TLS, e.g. Amazon SES SMTP on port 465).
 * Hosted Supabase Edge Functions block outbound ports 25 and 587, so STARTTLS ports map to 465.
 * Credentials come only from environment variables and are never logged or put in error messages.
 */
const encoder = new TextEncoder();
const decoder = new TextDecoder();

export type SmtpConfig = { host: string; port: number; user: string; pass: string; from: string; fromName: string | null };

/** SMTP settings from SMTP_HOST / SMTP_PORT / SMTP_USER / SMTP_PASS / SMTP_ADMIN_EMAIL / SMTP_SENDER_NAME, or null. */
export function smtpConfigFromEnv(): SmtpConfig | null {
  const host = Deno.env.get("SMTP_HOST")?.trim();
  const user = Deno.env.get("SMTP_USER")?.trim();
  const pass = Deno.env.get("SMTP_PASS");
  const from = (Deno.env.get("SMTP_ADMIN_EMAIL") || Deno.env.get("SES_FROM_EMAIL"))?.trim();
  if (!host || !user || !pass || !from) return null;
  const configured = Number(Deno.env.get("SMTP_PORT"));
  const port = configured === 465 || configured === 2465 ? configured : 465;
  return { host, port, user, pass, from, fromName: Deno.env.get("SMTP_SENDER_NAME")?.trim() || null };
}

function base64(text: string): string {
  const bytes = encoder.encode(text);
  let binary = "";
  for (let i = 0; i < bytes.length; i += 0x8000) binary += String.fromCharCode(...bytes.subarray(i, i + 0x8000));
  return btoa(binary);
}

/** RFC 2047 encoded word, so non-ASCII subjects and names (e.g. "–") arrive intact. */
const encodedWord = (text: string) => `=?UTF-8?B?${base64(text)}?=`;
const noBreaks = (value: string) => value.replace(/[\r\n]+/g, " ").trim();

class SmtpSession {
  private buffer = "";
  constructor(private readonly conn: Deno.TlsConn) {}

  async reply(): Promise<{ code: number; text: string }> {
    const lines: string[] = [];
    while (true) {
      let end = this.buffer.indexOf("\r\n");
      while (end === -1) {
        const chunk = new Uint8Array(4096);
        const read = await this.conn.read(chunk);
        if (read === null) throw new Error("SMTP server closed the connection.");
        this.buffer += decoder.decode(chunk.subarray(0, read), { stream: true });
        end = this.buffer.indexOf("\r\n");
      }
      const line = this.buffer.slice(0, end);
      this.buffer = this.buffer.slice(end + 2);
      lines.push(line);
      if (line.length < 4 || line[3] !== "-") return { code: Number(line.slice(0, 3)), text: lines.join(" | ") };
    }
  }

  async write(data: string) {
    const bytes = encoder.encode(data);
    let offset = 0;
    while (offset < bytes.length) offset += await this.conn.write(bytes.subarray(offset));
  }

  /** Sends one line and checks the reply code. `step` names the step in errors (never the line, which may hold credentials). */
  async command(line: string, expected: number[], step: string) {
    await this.write(`${line}\r\n`);
    const reply = await this.reply();
    if (!expected.includes(reply.code)) throw new Error(`SMTP ${step} failed (${reply.code}): ${reply.text.slice(0, 200)}`);
    return reply;
  }
}

export async function sendSmtpEmail(config: SmtpConfig, message: { to: string; subject: string; html: string }): Promise<void> {
  const to = noBreaks(message.to);
  const domain = config.from.split("@")[1] || "localhost";
  const conn = await Deno.connectTls({ hostname: config.host, port: config.port });
  const smtp = new SmtpSession(conn);
  // A server that stops answering must not keep the connection open after the caller's timeout.
  const timer = setTimeout(() => { try { conn.close(); } catch { /* already closed */ } }, 14_000);
  try {
    const greeting = await smtp.reply();
    if (greeting.code !== 220) throw new Error(`SMTP greeting failed (${greeting.code}).`);
    await smtp.command(`EHLO ${domain}`, [250], "EHLO");
    await smtp.command("AUTH LOGIN", [334], "AUTH");
    await smtp.command(base64(config.user), [334], "AUTH user");
    await smtp.command(base64(config.pass), [235], "AUTH password");
    await smtp.command(`MAIL FROM:<${config.from}>`, [250], "MAIL FROM");
    await smtp.command(`RCPT TO:<${to}>`, [250, 251], "RCPT TO");
    await smtp.command("DATA", [354], "DATA");

    const from = config.fromName ? `${encodedWord(noBreaks(config.fromName))} <${config.from}>` : `<${config.from}>`;
    const body = base64(message.html).replace(/.{1,76}/g, "$&\r\n");
    const headers = [
      `From: ${from}`,
      `To: <${to}>`,
      `Subject: ${encodedWord(noBreaks(message.subject))}`,
      `Date: ${new Date().toUTCString()}`,
      `Message-ID: <${crypto.randomUUID()}@${domain}>`,
      "MIME-Version: 1.0",
      "Content-Type: text/html; charset=UTF-8",
      "Content-Transfer-Encoding: base64",
    ].join("\r\n");
    // Base64 lines never start with ".", so no dot-stuffing is needed before the terminating "\r\n.\r\n".
    await smtp.command(`${headers}\r\n\r\n${body}.`, [250], "message");
    await smtp.command("QUIT", [221], "QUIT").catch(() => undefined);
  } finally {
    clearTimeout(timer);
    try { conn.close(); } catch { /* already closed */ }
  }
}

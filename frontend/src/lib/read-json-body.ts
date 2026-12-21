// Server-only: reads a request's JSON body with a hard size cap.

export type JsonBodyResult = { tooLarge: true } | { tooLarge: false; value: unknown };

/**
 * Reads a JSON body of at most `maxBytes`. Counts the bytes actually received, so a missing or false Content-Length
 * (e.g. a chunked upload) cannot get past the limit; reading stops as soon as the cap is passed.
 * Invalid JSON gives `{}` so the caller's schema reports the missing fields.
 */
export async function readJsonBody(req: Request, maxBytes: number): Promise<JsonBodyResult> {
  if (Number(req.headers.get('content-length') ?? 0) > maxBytes) return { tooLarge: true };
  const reader = req.body?.getReader();
  if (!reader) return { tooLarge: false, value: {} };

  const chunks: Uint8Array[] = [];
  let size = 0;
  for (;;) {
    const { done, value } = await reader.read();
    if (done) break;
    size += value.byteLength;
    if (size > maxBytes) {
      await reader.cancel().catch(() => {});
      return { tooLarge: true };
    }
    chunks.push(value);
  }

  const bytes = new Uint8Array(size);
  let offset = 0;
  for (const chunk of chunks) {
    bytes.set(chunk, offset);
    offset += chunk.byteLength;
  }
  try {
    return { tooLarge: false, value: JSON.parse(new TextDecoder().decode(bytes)) };
  } catch {
    return { tooLarge: false, value: {} };
  }
}

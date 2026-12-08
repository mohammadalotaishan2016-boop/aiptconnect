import "@supabase/functions-js/edge-runtime.d.ts";
import { createClient } from "npm:@supabase/supabase-js@2";

const corsHeaders = {
  "Access-Control-Allow-Origin": "*",
  "Access-Control-Allow-Headers":
    "authorization, apikey, x-client-info, content-type",
  "Access-Control-Allow-Methods": "GET, POST, OPTIONS",
};

// Roles allowed to read external data (same role names as profiles.role).
const ALLOWED_ROLES = new Set(["administrator", "sub_administrator"]);

// Laravel signs and verifies this exact path (query string excluded).
const API_PATH = "/api/external/data";
const UPSTREAM_TIMEOUT_MS = 25_000;

function jsonResponse(data: unknown, status = 200) {
  return new Response(JSON.stringify(data), {
    status,
    headers: { ...corsHeaders, "Content-Type": "application/json" },
  });
}

function toHex(bytes: Uint8Array): string {
  return Array.from(bytes).map((b) => b.toString(16).padStart(2, "0")).join("");
}

function toBase64(bytes: Uint8Array): string {
  let binary = "";
  for (const byte of bytes) binary += String.fromCharCode(byte);
  return btoa(binary);
}

async function sha256Hex(data: Uint8Array): Promise<string> {
  return toHex(new Uint8Array(await crypto.subtle.digest("SHA-256", data)));
}

/**
 * Accepts either a full PEM ("-----BEGIN PRIVATE KEY-----...") or the bare
 * base64 body, with real or escaped ("\n") line breaks. Returns PKCS#8 DER bytes.
 */
function privateKeyToDer(secret: string): Uint8Array {
  const base64 = secret
    .replace(/\\n/g, "\n")
    .replace(/-----(BEGIN|END) [A-Z ]*PRIVATE KEY-----/g, "")
    .replace(/\s+/g, "");
  return Uint8Array.from(atob(base64), (char) => char.charCodeAt(0));
}

/**
 * Accepts "https://host", "https://host/", "https://host/api/external" or
 * "https://host/api/external/clients" and returns "https://host".
 */
function normalizeBaseUrl(value: string): string {
  return value
    .trim()
    .replace(/\/+$/, "")
    .replace(/\/api\/external(\/(clients|data|sources))?$/, "")
    .replace(/\/+$/, "");
}

async function createSignature(
  privateKeySecret: string,
  timestamp: string,
  nonce: string,
  path: string,
): Promise<string> {
  const privateKey = await crypto.subtle.importKey(
    "pkcs8",
    privateKeyToDer(privateKeySecret),
    { name: "RSASSA-PKCS1-v1_5", hash: "SHA-256" },
    false,
    ["sign"],
  );

  // GET request: body is empty. Must match Laravel AuthenticateApiIntegration.
  const canonicalString = [
    "GET",
    path,
    timestamp,
    nonce,
    await sha256Hex(new Uint8Array()),
  ].join("\n");

  const signature = await crypto.subtle.sign(
    "RSASSA-PKCS1-v1_5",
    privateKey,
    new TextEncoder().encode(canonicalString),
  );

  return toBase64(new Uint8Array(signature));
}

Deno.serve(async (req: Request) => {
  if (req.method === "OPTIONS") {
    return new Response("ok", { headers: corsHeaders });
  }

  if (req.method !== "GET" && req.method !== "POST") {
    return jsonResponse({ error: "Method not allowed." }, 405);
  }

  try {
    // 1. Authenticated Supabase user.
    const authHeader = req.headers.get("Authorization");
    if (!authHeader?.startsWith("Bearer ")) {
      return jsonResponse({ error: "Please sign in to view external data." }, 401);
    }

    const supabaseUrl = Deno.env.get("SUPABASE_URL");
    const serviceRoleKey = Deno.env.get("SUPABASE_SERVICE_ROLE_KEY");
    if (!supabaseUrl || !serviceRoleKey) {
      console.error("aipt-external-clients: Supabase env is missing");
      return jsonResponse({ error: "External data is not configured yet." }, 503);
    }

    const db = createClient(supabaseUrl, serviceRoleKey, {
      auth: { persistSession: false, autoRefreshToken: false },
    });

    const { data: userData, error: authError } = await db.auth.getUser(
      authHeader.slice(7),
    );
    if (authError || !userData.user) {
      return jsonResponse({ error: "Your session has expired. Please sign in again." }, 401);
    }

    // 2. Role and status from the profile table (never from user metadata).
    const { data: profile, error: profileError } = await db
      .from("profiles")
      .select("role, status")
      .eq("id", userData.user.id)
      .single();

    if (profileError || !profile) {
      return jsonResponse({ error: "Your account profile could not be found." }, 403);
    }
    if (profile.status !== "active") {
      return jsonResponse({ error: "Your account is not active." }, 403);
    }
    if (!ALLOWED_ROLES.has(profile.role)) {
      return jsonResponse({ error: "You do not have access to external data." }, 403);
    }

    // 3. Server-side secrets for the Laravel API.
    const apiKey = Deno.env.get("AIPT_API_KEY");
    const apiBaseUrl = Deno.env.get("AIPT_API_URL");
    const privateKeySecret = Deno.env.get("AIPT_PRIVATE_KEY_B64");
    if (!apiKey || !apiBaseUrl || !privateKeySecret) {
      console.error("aipt-external-clients: AIPT_* secrets are missing", {
        AIPT_API_KEY: Boolean(apiKey),
        AIPT_API_URL: Boolean(apiBaseUrl),
        AIPT_PRIVATE_KEY_B64: Boolean(privateKeySecret),
      });
      return jsonResponse({ error: "External data is not configured yet." }, 503);
    }

    // 4. Signed request to Laravel.
    const source = new URL(req.url).searchParams.get("source") || "all";
    const apiUrl =
      normalizeBaseUrl(apiBaseUrl) + API_PATH + `?source=${encodeURIComponent(source)}`;

    const timestamp = Math.floor(Date.now() / 1000).toString();
    const nonce = toHex(crypto.getRandomValues(new Uint8Array(16)));

    let signature: string;
    try {
      signature = await createSignature(privateKeySecret, timestamp, nonce, API_PATH);
    } catch (error) {
      console.error(
        "aipt-external-clients: private key could not be used",
        error instanceof Error ? error.message : error,
      );
      return jsonResponse({ error: "External data is not configured correctly." }, 503);
    }

    let apiResponse: Response;
    try {
      apiResponse = await fetch(apiUrl, {
        method: "GET",
        headers: {
          Accept: "application/json",
          "X-API-KEY": apiKey,
          "X-TIMESTAMP": timestamp,
          "X-NONCE": nonce,
          "X-SIGNATURE": signature,
          // Skips the ngrok browser warning page when a tunnel is used for testing.
          "ngrok-skip-browser-warning": "true",
        },
        signal: AbortSignal.timeout(UPSTREAM_TIMEOUT_MS),
      });
    } catch (error) {
      console.error(
        "aipt-external-clients: Laravel API unreachable",
        error instanceof Error ? error.message : error,
      );
      return jsonResponse(
        { error: "The external data server could not be reached. Please try again later." },
        502,
      );
    }

    const responseText = await apiResponse.text();
    let responseData: unknown;
    try {
      responseData = JSON.parse(responseText);
    } catch {
      responseData = null;
    }

    if (!apiResponse.ok || responseData === null) {
      const upstreamMessage =
        responseData && typeof responseData === "object" && "message" in responseData
          ? String((responseData as { message: unknown }).message)
          : undefined;
      console.error("aipt-external-clients: Laravel API error", {
        status: apiResponse.status,
        message: upstreamMessage,
      });
      return jsonResponse(
        {
          error: "The external data server rejected the request.",
          upstream_status: apiResponse.status,
          upstream_message: upstreamMessage,
        },
        502,
      );
    }

    return jsonResponse({ success: true, data: responseData });
  } catch (error) {
    console.error(
      "aipt-external-clients: unexpected error",
      error instanceof Error ? error.message : "Unknown error",
    );
    return jsonResponse({ error: "Unable to load external data. Please try again." }, 500);
  }
});

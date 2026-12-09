// Client quotations browser regression (/client-dashboard/quotations).
// Starts a local mock Supabase that answers BOTH the Next middleware (server side) and the
// browser, plus an isolated Next dev server pointed at it, so no real project data is
// read or written and a running `npm run dev` (port 3000, .next-dev) is left untouched.
// Run: node scripts/client-quotation-browser-check.cjs
// Env (optional): TEST_PORT (default 3101), PLAYWRIGHT_MODULE, PLAYWRIGHT_CHANNEL (e.g. msedge).
const fs = require("node:fs");
const path = require("node:path");
const http = require("node:http");
const { spawn, execSync } = require("node:child_process");
const assert = require("node:assert/strict");
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || "playwright");

const frontendDir = path.resolve(__dirname, "..");
const appPort = Number(process.env.TEST_PORT || 3101);
const appUrl = "http://localhost:" + appPort;

const base = {
  official_fee: 175,
  attorney_fee: 170,
  total_fee: 345,
  currency: "USD",
  available: true,
};
const client = {
  id: "client",
  assigned_id: 79,
  company_name: "infoaipt",
  email: "fixture@example.invalid",
  address: "Office 10, Bldg. 03, South of Manarat\nAl Riyadh School, Exit 8",
  country_id: "cy",
  status: "Active",
  client_type: "non_chinese",
};
const user = {
  id: "fixture-user",
  aud: "authenticated",
  role: "authenticated",
  email: "fixture@example.invalid",
  user_metadata: { full_name: "Mohammad Alotaishan" },
  app_metadata: {},
  created_at: "2026-01-01T00:00:00Z",
};
// Materialized fee rows, served per country+category by `quotations?fee_lookup=true`.
const fees = ["cy", "af"].flatMap((country_id) =>
  ["Registration", "Renewal"].map((procedure_name) => ({
    ...base,
    id: country_id + procedure_name,
    client_type: client.client_type,
    country_id,
    category: "Trademark",
    procedure_name,
  })),
);
// Shape of `quotations?lookup=lite`: reference data plus fee availability, never fee amounts.
const lookup = {
  role: "client",
  current_client_id: "client",
  spreadsheet_revision: 1,
  spreadsheet_updated_at: "2026-09-23T00:00:00Z",
  clients: [client],
  services: [
    {
      id: "service",
      name: "Trademark",
      category: "",
      description: "Trademark",
    },
  ],
  projects: [],
  countries: [
    { id: "cy", name: "Cyprus", abbreviation: "CY", flag_url: "" },
    { id: "af", name: "Afghanistan", abbreviation: "AF", flag_url: "" },
  ],
  available_fees: fees.map(({ client_type, country_id, category, procedure_name, available, currency }) => ({
    client_type, country_id, category, procedure_name, available, currency,
  })),
  categories: [{ id: "trademark", name: "Trademark" }],
  procedures: [
    { id: "registration", name: "Registration", category: "Trademark" },
    { id: "renewal", name: "Renewal", category: "Trademark" },
  ],
  requirements: [
    {
      id: "r",
      country_id: "cy",
      service_id: "service",
      procedure_id: "registration",
      procedure: "Registration",
      description:
        "Trademark Application Requirements in Cyprus:\n• Information of the applicant: name, address, and nationality.\n• A signed POA.\n• Classes and Specifications of Goods/Services.\n• Priority document.\n• Mark representation (Logo).",
    },
  ],
  vat_rates: [],
  aripo_country_ids: [],
};
const quotes = ["Pending Approval", "Approved", "Rejected", "Cancelled"].map(
  (status, i) => ({
    id: "quote" + i,
    reference_no: "T-2026-" + (6027 - i) + "-CY",
    status,
    vat_rate: 0,
    vatable: true,
    currency: "USD",
    client_matter_ref: i ? "" : "79",
    invoice_date: "2026-09-" + (23 - i),
    discount: 0,
    total_official_fee: 1225,
    total_attorney_fee: 1190,
    total_other_fee: 0,
    total_vat: 0,
    grand_total: 2415,
    created_at: "2026-09-23",
    subject: "Registration in Cyprus.",
    client,
    quotation_items: [
      {
        country_id: "cy",
        category: "Trademark",
        procedure_name: "Registration",
        quantity: 1,
        class_count: 7,
        class_numbers: [],
        official_fee: 1225,
        attorney_fee: 1190,
        other_fee: 0,
        vat_rate: 0,
        requirement_ids: ["r"],
      },
    ],
  }),
);

// Default client permissions, keyed by the pages listed in the shared permission matrix.
const permissionMatrix = fs.readFileSync(path.resolve(frontendDir, "../backend/supabase/functions/_shared/permission-matrix.ts"), "utf8");
const permissions = Object.fromEntries([...permissionMatrix.matchAll(/\{ key: '([a-z-]+)'/g)].map(([, key]) => [key, {
  view: true,
  add: ["quotations", "customer-service"].includes(key),
  edit: ["quotations", "settings"].includes(key),
  update: ["quotations", "settings"].includes(key),
  delete: false,
}]));
assert.ok(permissions.quotations, "permission-matrix.ts page keys could not be read");

const requests = [];
let saved;
let edited;

function readBody(req) {
  return new Promise((resolve) => {
    let data = "";
    req.on("data", (chunk) => { data += chunk; });
    req.on("end", () => { try { resolve(data ? JSON.parse(data) : undefined); } catch { resolve(undefined); } });
  });
}

// One handler for every Supabase call: auth, PostgREST (rest/v1) and Edge Functions.
async function mockSupabase(req, res) {
  const cors = {
    "Access-Control-Allow-Origin": req.headers.origin || "*",
    "Access-Control-Allow-Credentials": "true",
    "Access-Control-Allow-Headers": req.headers["access-control-request-headers"] || "*",
    "Access-Control-Allow-Methods": "GET,POST,PUT,PATCH,DELETE,OPTIONS",
  };
  if (req.method === "OPTIONS") { res.writeHead(204, cors); res.end(); return; }
  const url = new URL(req.url, "http://localhost");
  if (process.env.TEST_DEBUG) console.log("[mock]", req.method, url.pathname + url.search);
  const params = url.searchParams;
  const body = ["POST", "PUT", "PATCH"].includes(req.method) ? await readBody(req) : undefined;
  // PostgREST returns one object for .single()/.maybeSingle() only when asked via Accept.
  const rest = (rows) => (String(req.headers.accept || "").includes("vnd.pgrst.object") ? rows[0] ?? null : rows);
  let payload;
  if (url.pathname.endsWith("/functions/v1/quotations")) {
    requests.push(url.search);
    if (req.method === "POST") {
      saved = body;
      payload = { id: "saved", reference_no: "T-2026-6028-CY" };
    } else if (params.get("lookup")) payload = lookup;
    else if (params.get("fee_lookup")) {
      payload = fees.filter((fee) => fee.country_id === params.get("country_id") && fee.category === params.get("category"));
    } else if (params.get("class_rates") || params.get("addon_fees")) payload = [];
    else {
      const rows = quotes.filter((q) => !params.get("status") || q.status === params.get("status"));
      if (params.get("search") === "slow") await new Promise((r) => setTimeout(r, 650));
      payload = { data: rows, total: rows.length };
    }
  } else if (url.pathname.endsWith("/functions/v1/quotations/quote0") && req.method === "PUT") {
    edited = body;
    payload = { id: "quote0", reference_no: quotes[0].reference_no };
  } else if (url.pathname.endsWith("/functions/v1/client-permissions")) payload = { permissions };
  else if (url.pathname.endsWith("/functions/v1/video-tutorials") && params.get("availability")) {
    // Dashboard cards gate their pages; mark every card available.
    payload = { data: ["schedule-of-fees", "quotations", "requirements", "statements", "poa", "projects", "notifications", "doa"]
      .map((card_key) => ({ card_key, is_available: true, coming_soon: false })) };
  } else if (url.pathname.endsWith("/functions/v1/client-updates")) payload = { data: {} };
  else if (url.pathname.endsWith("/auth/v1/user")) payload = user;
  else if (url.pathname.endsWith("/auth/v1/logout")) payload = {};
  else if (url.pathname.endsWith("/rest/v1/profiles"))
    payload = rest([{ role: "client", client_id: "client", status: "active" }]);
  else if (url.pathname.endsWith("/rest/v1/clients")) payload = rest([{ email: client.email, client_type: client.client_type }]);
  else if (url.pathname.includes("/rest/v1/")) payload = rest([]);
  else payload = { tickets: [], data: [], total: 0 };
  res.writeHead(200, { ...cors, "Content-Type": "application/json" });
  res.end(JSON.stringify(payload));
}

// @supabase/ssr keeps the session in a cookie the middleware and the browser both read.
function sessionCookie(supabaseUrl) {
  const expires = Math.floor(Date.now() / 1000) + 3600;
  const b64 = (value) => Buffer.from(JSON.stringify(value)).toString("base64url");
  const session = {
    access_token: b64({ alg: "HS256", typ: "JWT" }) + "." + b64({ sub: user.id, exp: expires, role: "authenticated" }) + ".fixture-signature",
    refresh_token: "fixture-refresh",
    token_type: "bearer",
    expires_at: expires,
    expires_in: 3600,
    user,
  };
  return {
    name: "sb-" + new URL(supabaseUrl).hostname.split(".")[0] + "-auth-token",
    value: "base64-" + b64(session),
    domain: "localhost",
    path: "/",
    sameSite: "Lax",
  };
}

async function waitForApp(child) {
  const deadline = Date.now() + 240_000;
  while (Date.now() < deadline) {
    if (child.exitCode !== null) throw Error("Next dev server exited early (code " + child.exitCode + ").");
    try {
      const response = await fetch(appUrl + "/login", { redirect: "manual" });
      if (response.status < 500) return;
    } catch { /* not listening yet */ }
    await new Promise((r) => setTimeout(r, 1000));
  }
  throw Error("Next dev server did not start on " + appUrl + " within 4 minutes.");
}

function stopApp(child) {
  if (!child || child.exitCode !== null) return;
  if (process.platform === "win32") {
    try { execSync("taskkill /pid " + child.pid + " /T /F", { stdio: "ignore" }); } catch { /* already gone */ }
  } else child.kill("SIGTERM");
}

(async () => {
  const mock = http.createServer((req, res) => {
    mockSupabase(req, res).catch((error) => { res.writeHead(500); res.end(String(error)); });
  });
  await new Promise((resolve) => mock.listen(0, resolve));
  const supabaseUrl = "http://localhost:" + mock.address().port;
  const app = spawn(process.execPath, [require.resolve("next/dist/bin/next", { paths: [frontendDir] }), "dev", "-p", String(appPort)], {
    cwd: frontendDir,
    // Process env wins over .env.local, so the app talks only to the mock.
    env: {
      ...process.env,
      AIPT_NEXT_DIST_DIR: ".next-browser-check",
      NEXT_PUBLIC_SUPABASE_URL: supabaseUrl,
      NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY: "fixture-publishable-key",
      NEXT_PUBLIC_SUPABASE_ANON_KEY: "fixture-publishable-key",
      SUPABASE_SERVICE_ROLE_KEY: "",
      NEXT_TELEMETRY_DISABLED: "1",
    },
    stdio: ["ignore", "ignore", "pipe"],
  });
  let appErrors = "";
  app.stderr.on("data", (chunk) => { appErrors = (appErrors + chunk).slice(-4000); });
  let browser;
  let page;
  const out = path.resolve(__dirname, "../../tmp/client-quotation-check");
  fs.mkdirSync(out, { recursive: true });
  try {
    await waitForApp(app);
    browser = await chromium.launch({ headless: true, channel: process.env.PLAYWRIGHT_CHANNEL || undefined });
    const context = await browser.newContext({ viewport: { width: 1440, height: 1050 } });
    await context.addCookies([sessionCookie(supabaseUrl)]);
    page = await context.newPage();
    const errors = [];
    page.on("pageerror", (e) => errors.push(e.message));
    if (process.env.TEST_DEBUG) page.on("console", (m) => console.log("[browser]", m.type(), m.text().slice(0, 300)));
    await page.goto(appUrl + "/client-dashboard/quotations");
    await page
      .locator(".client-quotation-page tbody tr")
      .filter({ hasText: "T-2026-6027-CY" })
      .waitFor({ timeout: 120_000 });
    console.log(
      "Verified reference typography and colors:",
      await page
        .locator(".client-quotation-page th")
        .first()
        .evaluate((e) => ({
          color: getComputedStyle(e).color,
          background: getComputedStyle(e).backgroundColor,
          padding: getComputedStyle(e).padding,
          font: getComputedStyle(e).fontFamily,
        })),
    );
    await page.screenshot({
      path: path.join(out, "desktop.png"),
      fullPage: true,
    });
    const pending = page.locator(".client-quotation-page tbody tr").filter({ hasText: quotes[0].reference_no });
    assert.equal(await page.locator('.client-quotation-page button[title="Edit quotation"]').count(), 1, "Only pending client quotations have Edit");
    await pending.getByTitle("Edit quotation", { exact: true }).click();
    await page.locator(".invoice-dialog").waitFor();
    await page.getByPlaceholder("Search country").fill("Cyprus");
    await page.locator(".invoice-dialog .search-multi").filter({ hasText: "Country" }).getByRole("checkbox", { name: "Cyprus", exact: true }).check();
    assert.equal(await page.getByRole("checkbox", { name: "Cyprus", exact: true }).isVisible(), false, "Selection closes searchable fee dropdown");
    await page.getByPlaceholder("Enter reference and attention details...").fill("Updated client matter");
    await page.screenshot({ path: path.join(out, "edit-pending.png"), fullPage: true });
    await page.getByTitle("Update Quotation", { exact: true }).click();
    await page.locator(".invoice-dialog").waitFor({ state: "hidden" });
    assert.equal(edited.items.length, 1, "Editing preserves the existing cart without duplication");
    assert.equal(edited.client_id, client.id);
    assert.equal(edited.client_matter_ref, "Updated client matter");
    assert.equal(saved, undefined, "Editing uses PUT rather than creating another invoice");
    const header = await page.locator(".client-fee-selection h2").evaluate(e => ({ background: getComputedStyle(e).backgroundColor, color: getComputedStyle(e).color }));
    assert.deepEqual(header, { background: "rgb(37, 169, 194)", color: "rgb(255, 255, 255)" });
    const before = requests.filter((q) =>
      new URLSearchParams(q).get("lookup"),
    ).length;
    await page.getByRole("tab", { name: "Approved", exact: true }).click();
    await page.waitForTimeout(500);
    await page.getByRole("tab", { name: "All", exact: true }).click();
    await page.waitForTimeout(500);
    assert.equal(
      requests.filter((q) => new URLSearchParams(q).get("lookup")).length,
      before,
      "Filters must not reload fee lookup",
    );
    const search = page.getByPlaceholder(
      "Search invoice, client, country, procedure...",
    );
    const count = requests.length;
    await search.fill("s");
    await search.fill("sl");
    await search.fill("slow");
    await page.waitForTimeout(350);
    await search.fill("latest");
    await page.waitForTimeout(1100);
    assert.equal(
      requests
        .slice(count)
        .filter(
          (q) =>
            new URLSearchParams(q).get("search") === "s" ||
            new URLSearchParams(q).get("search") === "sl",
        ).length,
      0,
      "Search must debounce",
    );
    await search.fill("");
    await page.waitForTimeout(400);
    await page
      .getByRole("combobox", { name: "Country", exact: true })
      .selectOption("cy");
    await page.locator(".client-procedure-field summary").click();
    await page
      .getByRole("checkbox", { name: "Registration", exact: true })
      .check();
    assert.equal(await page.locator(".client-procedure-field details").getAttribute("open"), null, "Selecting a procedure closes its menu");
    await page.locator(".client-procedure-field summary").click();
    await page.keyboard.press("Escape");
    assert.equal(await page.locator(".client-procedure-field details").getAttribute("open"), null);
    await page
      .getByRole("combobox", { name: "Type of class", exact: true })
      .selectOption("Per mark per class");
    await page.getByRole("spinbutton", { name: "Number of classes" }).fill("7");
    await page.locator(".client-fee-selection button[type=submit]").click();
    await page
      .getByRole("dialog", { name: "Submit quotation", exact: true })
      .waitFor();
    assert.equal(
      await page
        .locator(".client-quotation-preview .quotation-fees tbody tr")
        .count(),
      7,
    );
    assert.match(
      await page
        .locator(".client-quotation-preview .quotation-due")
        .innerText(),
      /2,415.00/,
    );
    assert.match(
      await page
        .locator(".client-quotation-preview .quotation-requirements")
        .innerText(),
      /signed POA/,
    );
    assert.equal(
      await page
        .locator(".client-quotation-preview th")
        .filter({ hasText: "VAT" })
        .count(),
      0,
    );
    assert.equal(
      await page
        .locator(".client-quotation-preview .quotation-footer-frame")
        .isVisible(),
      false,
    );
    assert.equal(
      await page
        .locator(".client-quotation-preview")
        .evaluate((e) => e.scrollWidth > e.clientWidth),
      false,
      "Preview columns must fit the dialog",
    );
    await page.screenshot({
      path: path.join(out, "submit-preview.png"),
      fullPage: true,
    });
    await page
      .locator(".client-quotation-preview footer button[type=submit]")
      .click();
    await page.locator(".quotation-success").waitFor();
    assert.equal(saved.items.length, 1);
    assert.equal(saved.items[0].class_count, 7);
    assert.equal(saved.items[0].official_fee, 1225);
    assert.equal(saved.items[0].attorney_fee, 1190);
    assert.deepEqual(saved.items[0].requirement_ids, ["r"]);
    await page.reload();
    await page.locator(".client-fee-selection").waitFor();
    await page.setViewportSize({ width: 390, height: 844 });
    await page.waitForTimeout(500);
    await page.screenshot({
      path: path.join(out, "mobile.png"),
      fullPage: true,
    });
    assert.equal(
      await page.evaluate(
        () => document.documentElement.scrollWidth > window.innerWidth,
      ),
      false,
      "Page must fit mobile width",
    );
    await page.setViewportSize({ width: 1440, height: 1050 });
    for (const [route, selector] of [
      ["overview", ".panel-title"], ["notifications", ".panel-title"],
      ["fees", ".client-table th"], ["invoices", ".panel-title"],
      ["projects", ".client-project-card > header"],
      ["requirements", ".country-table-wrap th"], ["settings", ".account-modal > header"],
      ["customer-service", ".client-conversation-list > header"],
    ]) {
      await page.goto(appUrl + "/client-dashboard/" + route);
      await page.locator(selector).first().waitFor();
      assert.equal(await page.locator(selector).first().evaluate(e => getComputedStyle(e).backgroundColor), "rgb(37, 169, 194)", route + " shares the reference card header");
    }
    assert.deepEqual(errors, []);
    console.log(
      "Client browser checks passed: pending-only editing, PUT save, dropdown dismissal, eight page headers, catalog reuse, preview, mock submission, mobile width.",
    );
  } catch (error) {
    if (page) {
      console.error("Failed at " + page.url() + " (screenshot: " + path.join(out, "failure.png") + ")");
      await page.screenshot({ path: path.join(out, "failure.png"), fullPage: true }).catch(() => {});
      console.error("Visible text:\n" + (await page.locator("body").innerText().catch(() => "")).slice(0, 1200));
    }
    if (appErrors.trim()) console.error("Next dev server stderr (tail):\n" + appErrors);
    throw error;
  } finally {
    await browser?.close();
    stopApp(app);
    mock.close();
  }
})().catch((e) => {
  console.error(e);
  process.exitCode = 1;
});

// Read-only diagnostic: why does the client quotation Procedure list come up empty?
// Usage (from frontend/): node scripts/diagnose-quotation-procedures.cjs [Country] [Category] [tier]
// Example: node scripts/diagnose-quotation-procedures.cjs Afghanistan Trademark chinese
// Reads .env.local; prints no keys. Only GET requests.
const fs = require("node:fs");
const path = require("node:path");

// Same precedence as `next dev`: .env.development.local overrides .env.local.
const env = {};
for (const file of [".env.local", ".env.development.local"]) {
  const full = path.resolve(__dirname, "..", file);
  if (!fs.existsSync(full)) continue;
  for (const line of fs.readFileSync(full, "utf8").split(/\r?\n/)) {
    const match = line.match(/^([A-Z_]+)=(.*)$/);
    if (match && match[2].trim()) env[match[1]] = match[2].trim().replace(/^"|"$/g, "");
  }
}
const url = env.NEXT_PUBLIC_SUPABASE_URL;
const key = env.SUPABASE_SERVICE_ROLE_KEY;
const [countryName = "Afghanistan", category = "Trademark", tier = "chinese"] = process.argv.slice(2);
const norm = (value) => String(value ?? "").toLowerCase().replace(/[^a-z0-9]/g, "");

async function get(resource) {
  const response = await fetch(`${url}/rest/v1/${resource}`, { headers: { apikey: key, Authorization: `Bearer ${key}` } });
  if (!response.ok) throw Error(`${resource.split("?")[0]} -> HTTP ${response.status}`);
  return response.json();
}

(async () => {
  console.log("Project ref:", new URL(url).hostname.split(".")[0]);
  const [workbook] = await get("spreadsheet_workbooks?select=revision");
  const [country] = await get(`countries?select=id,name&name=eq.${encodeURIComponent(countryName)}&deleted_at=is.null`);
  if (!country) throw Error(`Country "${countryName}" not found.`);
  const fees = await get(`materialized_fees?select=procedure_name,available,currency&revision=eq.${workbook.revision}&client_type=eq.${tier}&country_id=eq.${country.id}&category=eq.${category}`);
  const procedures = await get("procedures?select=description,client_visible,services!inner(service)&deleted_at=is.null");
  console.log(`Workbook revision ${workbook.revision}; ${country.name} / ${category} / ${tier}: ${fees.length} fee rows`);
  for (const fee of fees) {
    const sameName = procedures.filter((item) => norm(item.description) === norm(fee.procedure_name));
    const shown = sameName.some((item) => item.description === fee.procedure_name && item.services?.service === category && item.client_visible);
    console.log(`\n- Fee "${fee.procedure_name}" available=${fee.available} currency=${fee.currency} -> ${shown ? "SHOWN to client" : "NOT shown"}`);
    for (const item of sameName) console.log(`    catalog: "${item.description}" service=${item.services?.service} client_visible=${item.client_visible}`);
    if (!sameName.length) console.log("    catalog: no procedure with this name");
  }
  console.log(`\n${category} procedures in the catalog:`);
  for (const item of procedures.filter((row) => row.services?.service === category)) console.log(`    "${item.description}" client_visible=${item.client_visible}`);
})().catch((error) => { console.error("Diagnostic failed:", error.message); process.exit(1); });

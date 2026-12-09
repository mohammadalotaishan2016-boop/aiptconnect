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

async function rpc(name, args) {
  const response = await fetch(`${url}/rest/v1/rpc/${name}`, {
    method: "POST",
    headers: { apikey: key, Authorization: `Bearer ${key}`, "Content-Type": "application/json" },
    body: JSON.stringify(args),
  });
  if (!response.ok) throw Error(`rpc ${name} -> HTTP ${response.status}`);
  return response.json();
}

// --headers: list every workbook sheet and the procedure headers found in its first 4 rows,
// then the procedure names that reached materialized_fees per tier and category.
async function headers() {
  console.log("Project ref:", new URL(url).hostname.split(".")[0]);
  const ignore = new Set(["procedure", "group", "country", "code", "classes", "officialfeesus", "attorneyfeesus", "totalus", "officialfeesusd", "attorneyfeesusd", "totalusd"]);
  for (let index = 0; index < 200; index += 1) {
    const sheet = await rpc("get_workbook_sheet", { sheet_index: index });
    if (!sheet) break;
    const found = new Set();
    for (const [address, raw] of Object.entries(sheet.cells ?? {})) {
      const match = /^[A-Z]+([1-4])$/i.exec(address);
      const value = String(raw ?? "").trim();
      if (match && value && !value.startsWith("=") && !ignore.has(norm(value)) && !/^\d+(\.\d+)?$/.test(value)) found.add(value);
    }
    console.log(`#${index} "${sheet.name}": ${[...found].join(" | ") || "(no text headers in rows 1-4)"}`);
  }
  const [workbook] = await get("spreadsheet_workbooks?select=revision");
  const rows = await get(`materialized_fees?select=client_type,category,procedure_name&revision=eq.${workbook.revision}&limit=100000`);
  const groups = new Map();
  for (const row of rows) {
    const group = `${row.client_type ?? "generic"} / ${row.category}`;
    if (!groups.has(group)) groups.set(group, new Set());
    groups.get(group).add(row.procedure_name);
  }
  console.log(`\nMaterialized procedures (revision ${workbook.revision}):`);
  for (const [group, names] of [...groups].sort()) console.log(`  ${group}: ${[...names].sort().join(" | ")}`);
}

(async () => {
  if (process.argv.includes("--headers")) return headers();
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

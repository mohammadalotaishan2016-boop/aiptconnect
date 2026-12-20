// L4b one-off: give the FIRST administrator a login username (nobody can set their own on /users).
//
// Usage (from frontend/):
//   node scripts/bootstrap-admin-username.cjs --email admin@example.com --username jsmith
//   Non-local Supabase (staging / production) also needs: --confirm-remote <project-ref>   (separate approval)
//
// Steps: checks the name format (STAFF_USERNAME) and that no Laravel client portal account uses it, then calls the
// service-role-only database function public.bootstrap_admin_username (migration 202612200002), which refuses once
// any administrator already has a username. Reads keys from the environment (.env*.local); never prints them.
const path = require('path'), fs = require('fs'), Module = require('module');
const FRONT = path.resolve(__dirname, '..');
require('@next/env').loadEnvConfig(FRONT, true, { info() {}, error() {} });

const arg = (name) => { const i = process.argv.indexOf(`--${name}`); return i > 0 ? (process.argv[i + 1] ?? '') : ''; };
const email = arg('email').trim().toLowerCase();
const username = arg('username').trim().toLowerCase();
const confirmRemote = arg('confirm-remote').trim();
// Throws; the single handler below prints it and sets the exit code (no process.exit while requests close).
class Refused extends Error {}
const fail = (message) => { throw new Refused(message); };

// Load the app's own TypeScript helpers (same rule and Laravel check as the /users page), no duplicates.
const ts = require('typescript');
const origResolve = Module._resolveFilename;
Module._resolveFilename = function (request, parent, ...rest) {
  if (request.startsWith('.') && parent?.filename?.endsWith('.ts')) {
    const base = path.resolve(path.dirname(parent.filename), request);
    for (const c of [base, `${base}.ts`]) if (fs.existsSync(c) && fs.statSync(c).isFile()) return c;
  }
  return origResolve.call(this, request, parent, ...rest);
};
require.extensions['.ts'] = (m, f) => m._compile(ts.transpileModule(fs.readFileSync(f, 'utf8'), { compilerOptions: { module: 1, target: 9, esModuleInterop: true } }).outputText, f);
const { STAFF_USERNAME, STAFF_USERNAME_HINT } = require(path.join(FRONT, 'src/lib/auth/portal-username.ts'));
const { laravelPortalUsernameTaken } = require(path.join(FRONT, 'src/lib/laravel-api.ts'));
const { createClient } = require('@supabase/supabase-js');

(async () => {
  if (!email || !username) fail('use --email <administrator email> --username <name>.');
  if (!STAFF_USERNAME.test(username)) fail(`username: ${STAFF_USERNAME_HINT}`);

  const url = (process.env.NEXT_PUBLIC_SUPABASE_URL ?? '').trim();
  const serviceKey = (process.env.SUPABASE_SERVICE_ROLE_KEY ?? '').trim();
  if (!url || !serviceKey) fail('NEXT_PUBLIC_SUPABASE_URL and SUPABASE_SERVICE_ROLE_KEY must be set (server environment).');
  const host = new URL(url).hostname;
  const local = host === '127.0.0.1' || host === 'localhost';
  if (!local && confirmRemote !== host.split('.')[0]) fail(`${host} is not local. Add --confirm-remote ${host.split('.')[0]} only with approval for that project.`);
  console.log(`Target Supabase: ${local ? 'LOCAL' : host}`);

  let taken;
  try { taken = await laravelPortalUsernameTaken(username, { fresh: true }); }
  catch { return fail('could not check the name against Laravel client portal accounts (Laravel unreachable). Nothing changed.'); }
  if (taken) fail('a Laravel client portal account already uses this username. Choose another one.');

  const db = createClient(url, serviceKey, { auth: { autoRefreshToken: false, persistSession: false } });
  const { data, error } = await db.rpc('bootstrap_admin_username', { p_email: email, p_username: username });
  if (error) fail(error.code === '23505' ? 'that username is already used by another account.' : error.message);
  console.log(`Done: the administrator ${email} can now also log in with the username "${data}".`);
})().catch((cause) => {
  console.error(`Refused: ${cause instanceof Error ? cause.message : String(cause)}`);
  process.exitCode = 1;
});

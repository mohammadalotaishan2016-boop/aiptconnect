// B3 unit test: the REAL frontend/src/lib/laravel-api.ts with a mocked Laravel (global fetch). No network.
// Laravel 401/403 must become 502 with a friendly message; logs must not contain the key, API key or signature.
// Usage: node laravel-api-test.cjs <repo>/frontend
const path = require('path'), fs = require('fs'), Module = require('module');
const { generateKeyPairSync } = require('crypto');
const FRONT = process.argv[2];
const ts = require(require.resolve('typescript', { paths: [FRONT] }));

const { privateKey } = generateKeyPairSync('rsa', { modulusLength: 2048, privateKeyEncoding: { type: 'pkcs8', format: 'pem' }, publicKeyEncoding: { type: 'spki', format: 'pem' } });
Object.assign(process.env, {
  LARAVEL_API_URL: 'https://laravel.test.invalid', LARAVEL_API_PATH: '/api/external/clients',
  LARAVEL_API_KEY: 'test-api-key-SECRET-123', LARAVEL_API_PRIVATE_KEY: privateKey,
});

// Transpile TS on require; stub the Supabase server module (not used by these code paths).
const serverTs = path.normalize(path.join(FRONT, 'src/lib/supabase/server.ts'));
const origResolve = Module._resolveFilename;
Module._resolveFilename = function (request, parent, ...rest) {
  if (request.startsWith('.') && parent?.filename?.endsWith('.ts')) {
    const base = path.resolve(path.dirname(parent.filename), request);
    for (const c of [base, base + '.ts', base + '.tsx']) if (fs.existsSync(c) && fs.statSync(c).isFile()) return c;
  }
  return origResolve.call(this, request, parent, ...rest);
};
const origLoad = Module._load;
Module._load = function (request, parent, ...rest) {
  const resolved = (() => { try { return Module._resolveFilename(request, parent); } catch { return null; } })();
  if (resolved && path.normalize(resolved) === serverTs) return { createServerClient: async () => { throw Error('not used'); }, createAdminClient: () => { throw Error('not used'); } };
  return origLoad.call(this, request, parent, ...rest);
};
require.extensions['.ts'] = (module, filename) => {
  module._compile(ts.transpileModule(fs.readFileSync(filename, 'utf8'), { compilerOptions: { module: 1, target: 9, esModuleInterop: true }, fileName: filename }).outputText, filename);
};
const { laravelGet, laravelClientMe, laravelErrorResponse, LaravelApiError } = require(path.join(FRONT, 'src/lib/laravel-api.ts'));
const { linkErrorResponse } = require(path.join(FRONT, 'src/lib/laravel-clients.ts'));

let lastHeaders = null, logs = [];
const origError = console.error;
console.error = (...args) => { logs.push(args.map(String).join(' ')); };
const mockLaravel = (status, body) => { global.fetch = async (_url, init) => { lastHeaders = init.headers; return new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } }); }; };

let pass = 0, fail = 0;
const check = (label, ok, detail = '') => { ok ? pass++ : fail++; origError.call(console, `${ok ? 'PASS' : 'FAIL'} ${label}${ok ? '' : ' ' + detail}`); };
const attempt = async () => { try { return { body: await laravelGet('trademark_clients') }; } catch (e) { return { error: e }; } };
const FRIENDLY = 'The Laravel connection was refused. Please contact support.';

(async () => {
  for (const status of [401, 403]) {
    logs = [];
    mockLaravel(status, { success: false, message: 'Invalid signature.' });
    const { error } = await attempt();
    check(`Laravel ${status} -> LaravelApiError 502`, error instanceof LaravelApiError && error.status === 502, `${error?.status}`);
    check(`Laravel ${status} -> friendly message`, error?.message === FRIENDLY, error?.message);
    const route = laravelErrorResponse(error, 't');
    check(`Laravel ${status} -> shared route mapping 502`, route.status === 502 && route.error === FRIENDLY, JSON.stringify(route));
    const admin = linkErrorResponse(error, 't');
    check(`Laravel ${status} -> admin link route mapping 502`, admin.status === 502 && admin.error === FRIENDLY, JSON.stringify(admin));
    const logged = logs.join('\n');
    check(`Laravel ${status} -> logged on server`, /refused the request \(\d+\) for source=trademark_clients/.test(logged), logged);
    const secrets = [process.env.LARAVEL_API_KEY, lastHeaders['X-SIGNATURE'], lastHeaders['X-NONCE'], 'BEGIN PRIVATE KEY', privateKey.split('\n')[1]];
    check(`Laravel ${status} -> no key, API key, signature or nonce in logs or message`, secrets.every(s => !logged.includes(s) && !error.message.includes(s)));
  }
  mockLaravel(404, { success: false, message: 'Not found.' });
  let r = await attempt();
  check('Laravel 404 still 404 (unchanged)', r.error?.status === 404 && r.error.message === 'Not found.', `${r.error?.status}`);
  mockLaravel(400, { success: false, message: 'Invalid source.' });
  r = await attempt();
  check('Laravel 400 still 400 (unchanged)', r.error?.status === 400, `${r.error?.status}`);
  mockLaravel(500, { success: false, message: 'SQLSTATE secret host db' });
  r = await attempt();
  check('Laravel 500 still 502 without details (unchanged)', r.error?.status === 502 && !r.error.message.includes('SQLSTATE'), r.error?.message);
  mockLaravel(200, { success: true, data: [{ id: 1, client_name: 'X' }] });
  r = await attempt();
  check('Laravel 200 still returns data (unchanged)', Array.isArray(r.body?.data) && r.body.data.length === 1);
  check('request is still signed (X-SIGNATURE, X-NONCE, X-TIMESTAMP, X-API-KEY)', ['X-SIGNATURE', 'X-NONCE', 'X-TIMESTAMP', 'X-API-KEY'].every(h => lastHeaders[h]));

  // L4a: laravelClientMe returns null (session ended) ONLY for Laravel's own invalid-client-token answer.
  const me = async () => { try { return { value: await laravelClientMe('client-token-x') }; } catch (e) { return { error: e }; } };
  mockLaravel(401, { success: false, message: 'Client session is missing or expired. Log in again.' });
  r = await me();
  check('client/me 401 invalid client token -> null (session ended)', r.value === null && !r.error, `${r.error?.message}`);
  for (const message of ['Invalid signature.', 'Invalid API key.', 'Request timestamp expired.', '']) {
    mockLaravel(401, { success: false, message });
    r = await me();
    check(`client/me 401 "${message}" -> error 502, not session end`, r.error instanceof LaravelApiError && r.error.status === 502, `${r.value} ${r.error?.status}`);
  }
  mockLaravel(200, { success: true, data: {} });
  r = await me();
  check('client/me 200 without profile -> error 502, not session end', r.error?.status === 502, `${r.value}`);
  mockLaravel(503, { success: false, message: 'down' });
  r = await me();
  check('client/me 503 -> error 502, not session end', r.error?.status === 502, `${r.value}`);
  mockLaravel(200, { success: true, data: { profile: { email: 'a@b.c', company_name: 'ABC CORPORATION' } } });
  r = await me();
  check('client/me 200 -> profile with company_name', r.value?.company_name === 'ABC CORPORATION');
  check('client/me sends X-CLIENT-TOKEN', lastHeaders['X-CLIENT-TOKEN'] === 'client-token-x');
  origError.call(console, `\n${pass} passed, ${fail} failed`);
  process.exitCode = fail ? 1 : 0;
})().catch(e => { origError.call(console, 'HARNESS ERROR', e); process.exitCode = 1; });

// L3a phase 3: GET /api/client/laravel-projects end to end.
// Real route + real laravel-api.ts / laravel-clients.ts + real migration in PGlite (RLS applies through a fake
// Supabase client that runs each query as the caller's Postgres role). Laravel is a mocked global fetch that
// VERIFIES the RSA signature like AuthenticateApiIntegration (including X-QUERY-HASH). No network, no Supabase.
// Usage: node laravel-projects-test.cjs <repo>/frontend supabase-stub.sql <repo>/backend/supabase/migrations/202612120001_l3a_client_laravel_links.sql
const path = require('path'), fs = require('fs'), Module = require('module');
const { createHash, createVerify, generateKeyPairSync } = require('crypto');
const FRONT = process.argv[2], STUB = process.argv[3], MIG = process.argv[4];
const ts = require(require.resolve('typescript', { paths: [FRONT] }));
const { PGlite } = require('@electric-sql/pglite');
const db = new PGlite();
let currentUser = null;

const { privateKey, publicKey } = generateKeyPairSync('rsa', { modulusLength: 2048, privateKeyEncoding: { type: 'pkcs8', format: 'pem' }, publicKeyEncoding: { type: 'spki', format: 'pem' } });
Object.assign(process.env, {
  LARAVEL_API_URL: 'https://laravel.test.invalid', LARAVEL_API_PATH: '/api/external/clients',
  LARAVEL_API_KEY: 'test-api-key-SECRET-456', LARAVEL_API_PRIVATE_KEY: privateKey,
});

// ---- fake Supabase server client (same approach as api-test.cjs) --------------------------------
async function asCaller(sql, params) {
  await db.exec('begin');
  try {
    await db.exec(currentUser ? 'set local role authenticated' : 'set local role anon');
    await db.query("select set_config('request.jwt.claims', $1, true)", [JSON.stringify(currentUser ? { sub: currentUser, role: 'authenticated' } : { role: 'anon' })]);
    const result = await db.query(sql, params);
    await db.exec('commit');
    return { data: result.rows, error: null };
  } catch (e) { await db.exec('rollback'); return { data: null, error: { code: e.code, message: e.message } }; }
}
function from(table) {
  const where = [], params = []; let cols = '*';
  const builder = {
    select(c) { cols = c.split(',').map(s => s.trim()).join(', '); return builder; },
    eq(c, v) { params.push(v); where.push(`${c} = $${params.length}`); return builder; },
    is(c, v) { where.push(`${c} is ${v === null ? 'null' : 'not null'}`); return builder; },
    sql() { return `select ${cols} from public.${table}${where.length ? ' where ' + where.join(' and ') : ''}`; },
    async maybeSingle() { const r = await asCaller(builder.sql(), params); return { data: r.data ? r.data[0] ?? null : null, error: r.error }; },
    async single() { const r = await asCaller(builder.sql(), params); return r.error ? r : r.data.length === 1 ? { data: r.data[0], error: null } : { data: null, error: { code: 'PGRST116', message: 'not one row' } }; },
    then(res, rej) { return asCaller(builder.sql(), params).then(res, rej); },
  };
  return builder;
}
const fakeClient = {
  auth: { async getUser() { return { data: { user: currentUser ? { id: currentUser } : null }, error: currentUser ? null : { message: 'no session' } }; } },
  from,
  async rpc(name, args = {}) {
    const keys = Object.keys(args);
    const r = await asCaller(`select public.${name}(${keys.map((k, i) => `${k} => $${i + 1}`).join(', ')}) as result`, keys.map(k => args[k]));
    return r.error ? { data: null, error: r.error } : { data: r.data[0].result, error: null };
  },
};

// ---- mocked Laravel: verifies the signature exactly like the PHP middleware --------------------
// PHP canonicalQuery(): split the RAW query on &, drop empty pairs, urldecode, rawurlencode, keep order.
const rawurlencode = s => encodeURIComponent(s).replace(/[!'()*]/g, c => '%' + c.charCodeAt(0).toString(16).toUpperCase());
const urldecode = s => decodeURIComponent(s.replace(/\+/g, ' '));
const phpCanonical = raw => raw.split('&').filter(Boolean).map(p => {
  const i = p.indexOf('='), k = i < 0 ? p : p.slice(0, i), v = i < 0 ? '' : p.slice(i + 1);
  return rawurlencode(urldecode(k)) + '=' + rawurlencode(urldecode(v));
}).join('&');
function laravelVerify(url, headers) {
  const u = new URL(url);
  const lines = ['GET', u.pathname, headers['X-TIMESTAMP'], headers['X-NONCE'], createHash('sha256').update('').digest('hex')];
  if ('X-QUERY-HASH' in headers) {
    const expected = createHash('sha256').update(phpCanonical(u.search.slice(1))).digest('hex');
    if (headers['X-QUERY-HASH'] !== expected) return 'Invalid query signature.';
    lines.push(expected);
  }
  const v = createVerify('RSA-SHA256'); v.update(lines.join('\n')); v.end();
  return headers['X-API-KEY'] === process.env.LARAVEL_API_KEY && v.verify(publicKey, Buffer.from(headers['X-SIGNATURE'], 'base64')) ? null : 'Invalid signature.';
}
const row = (id, name, extra = {}) => ({
  id, department: 'trademark', name, aipt_ref: `AIPT-${id}`, client_ref: `CR-${id}`, procedure: 'TM - Application', status: 'Filed',
  country: 'Saudi Arabia', country_code: 'SA', classes: '9', filing_no: `F-${id}`, filing_date: '2026-01-10', register_no: null,
  renewal_date: null, created_at: '2026-01-01 10:00:00',
  documents: [{ name: 'receipt.pdf', date: '2026-01-11' }],
  timeline: [{ kind: 'status', from: 'Filed', to: 'Under Examination', date: '2026-02-01', due_date: null }], ...extra,
});
const LARAVEL = {
  101: [
    row(5001, 'ACME <b>Gold</b>', {
      // Defence in depth: even if Laravel sent these, the route must drop or clean them.
      comment: 'STAFF SECRET', added_by: 3, client_comments: 'STAFF SECRET',
      documents: [{ name: 'secret-folder/sub/office-action.pdf', date: '2026-02-03' }, { name: 'C:\\stored\\abc\\poa.pdf', date: null },
        { name: 'folder/', date: null }, { name: 'a&#47;b.pdf', date: null }],
      timeline: [{ kind: 'status', from: 'Filed', to: 'Under Examination', date: '2026-02-01', due_date: '2026-03-01', changed_by: 'Staff Person' }, { kind: 'procedure', from: 'x', to: 'y' }],
    }),
    row(5002, 'ACME Silver'), row(5003, 'Other Mark'),
  ],
  102: [row(6001, 'Rose')],
};
const calls = [];
let laravelMode = 'up'; // 'up' | 'down' | 'refuse' | 'error500'
global.fetch = async (url, init) => {
  const u = new URL(String(url));
  calls.push({ url: u, headers: init.headers });
  if (laravelMode === 'down') throw new TypeError('fetch failed');
  const json = (status, body) => new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });
  if (laravelMode === 'refuse') return json(401, { success: false, message: 'Invalid signature.' });
  if (laravelMode === 'error500') return json(500, { success: false, message: 'SQLSTATE[HY000] secret-db-host' });
  const refused = laravelVerify(u, init.headers);
  if (refused) return json(401, { success: false, message: refused });
  const q = u.searchParams;
  if (q.get('source') !== 'client_projects') return json(200, { success: true, data: [] });
  if (!('X-QUERY-HASH' in init.headers)) return json(401, { success: false, message: 'This source requires a signed query.' });
  const all = LARAVEL[q.get('client_id')];
  if (!all) return json(404, { success: false, message: 'Client not found.' });
  const page = Number(q.get('page') || 1), perPage = Number(q.get('per_page') || 10), search = (q.get('search') || '').toLowerCase();
  const matched = all.filter(r => !search || r.name.toLowerCase().includes(search));
  return json(200, { success: true, data: matched.slice((page - 1) * perPage, page * perPage), meta: { page, per_page: perPage, total: matched.length } });
};

// ---- module loading: transpile TS on require; stub only supabase/server.ts ---------------------
const serverTs = path.normalize(path.join(FRONT, 'src/lib/supabase/server.ts'));
const origResolve = Module._resolveFilename;
const nextPaths = { paths: [FRONT] };
const zodPath = require.resolve('zod', nextPaths), nextServerPath = require.resolve('next/server', nextPaths);
Module._resolveFilename = function (request, parent, ...rest) {
  if (request === 'zod') return zodPath;
  if (request === 'next/server') return nextServerPath;
  if (request.startsWith('.') && parent?.filename?.endsWith('.ts')) {
    const base = path.resolve(path.dirname(parent.filename), request);
    for (const c of [base, base + '.ts', base + '.tsx', path.join(base, 'index.ts')]) if (fs.existsSync(c) && fs.statSync(c).isFile()) return c;
  }
  return origResolve.call(this, request, parent, ...rest);
};
const origLoad = Module._load;
Module._load = function (request, parent, ...rest) {
  const resolved = (() => { try { return Module._resolveFilename(request, parent); } catch { return null; } })();
  if (resolved && path.normalize(resolved) === serverTs) return { createServerClient: async () => fakeClient, createAdminClient: () => { throw Error('service role must not be used'); } };
  return origLoad.call(this, request, parent, ...rest);
};
require.extensions['.ts'] = (module, filename) => {
  module._compile(ts.transpileModule(fs.readFileSync(filename, 'utf8'), { compilerOptions: { module: 1, target: 9, esModuleInterop: true, jsx: 4 }, fileName: filename }).outputText, filename);
};
const { NextRequest } = require(nextServerPath);
const route = require(path.join(FRONT, 'app/api/client/laravel-projects/route.ts'));
const { canonicalQuery, laravelGet } = require(path.join(FRONT, 'src/lib/laravel-api.ts'));

// ---- helpers ----------------------------------------------------------------------------------
const U = {
  admin: 'a0000000-0000-4000-8000-000000000001', a1: 'a0000000-0000-4000-8000-000000000002', a2: 'a0000000-0000-4000-8000-000000000003',
  b1: 'a0000000-0000-4000-8000-000000000004', c1: 'a0000000-0000-4000-8000-000000000005', nomember: 'a0000000-0000-4000-8000-000000000006',
  noview: 'a0000000-0000-4000-8000-000000000007', d1: 'a0000000-0000-4000-8000-000000000008', pending: 'a0000000-0000-4000-8000-000000000009',
};
const TA = 'c0000000-0000-4000-8000-00000000000a', TB = 'c0000000-0000-4000-8000-00000000000b', TC = 'c0000000-0000-4000-8000-00000000000c', TD = 'c0000000-0000-4000-8000-00000000000d';
const ROW_KEYS = ['id', 'department', 'name', 'aipt_ref', 'client_ref', 'procedure', 'status', 'country', 'country_code', 'classes',
  'filing_no', 'filing_date', 'register_no', 'renewal_date', 'created_at', 'documents', 'timeline'];
const get = (q = '') => route.GET(new NextRequest('http://localhost/api/client/laravel-projects' + (q ? '?' + q : '')));
const projectCalls = () => calls.filter(c => c.url.searchParams.get('source') === 'client_projects');
let pass = 0, fail = 0;
const check = (label, ok, detail = '') => { ok ? pass++ : fail++; console.log(`${ok ? 'PASS' : 'FAIL'} ${label}${ok ? '' : ' ' + detail}`); };
async function expect(label, q, status, test) {
  const res = await get(q); const body = await res.json().catch(() => ({}));
  check(`${label}: ${res.status}`, res.status === status && (!test || test(body)), JSON.stringify(body).slice(0, 300));
  return body;
}
const adminRpc = async (name, args) => { const prev = currentUser; currentUser = U.admin; const r = await fakeClient.rpc(name, args); currentUser = prev; if (r.error) throw Error(r.error.message); return r.data; };
const contractShape = b => b && typeof b.linked === 'object' && ['trademark', 'patent', 'litigation'].every(d => typeof b.linked[d] === 'boolean')
  && Array.isArray(b.data) && b.meta && ['page', 'per_page', 'total'].every(k => Number.isInteger(b.meta[k])) && Array.isArray(b.unavailable)
  && Object.keys(b).sort().join() === 'data,linked,meta,unavailable';

(async () => {
  await db.exec(fs.readFileSync(STUB, 'utf8')); await db.exec(fs.readFileSync(MIG, 'utf8'));
  await db.exec(`
    create table public.client_permission_sets (user_id uuid primary key references auth.users(id), permissions jsonb not null, revision int not null default 1,
      updated_at timestamptz not null default now(), updated_by uuid);
    alter table public.client_permission_sets enable row level security;
    create policy own_permission_set on public.client_permission_sets for select to authenticated using (user_id = (select auth.uid()));
    insert into auth.users (id) values ${Object.values(U).map(id => `('${id}')`).join(', ')};
    insert into public.clients (id, company_name, email, phone, client_type, address, country_id) values
      ('${TA}', 'Acme Trading', 'a@x.invalid', '+0 1', 'Corporate', 'Addr', (select id from public.countries limit 1)),
      ('${TB}', 'Rose Tech', 'b@x.invalid', '+0 2', 'Corporate', 'Addr', (select id from public.countries limit 1)),
      ('${TC}', 'Unlinked Co', 'c@x.invalid', '+0 3', 'Corporate', 'Addr', (select id from public.countries limit 1)),
      ('${TD}', 'Patent Only', 'd@x.invalid', '+0 4', 'Corporate', 'Addr', (select id from public.countries limit 1));
    insert into public.profiles (id, role, status, client_id) values
      ('${U.admin}', 'administrator', 'active', null), ('${U.a1}', 'client', 'active', '${TA}'), ('${U.a2}', 'client', 'active', '${TA}'),
      ('${U.b1}', 'client', 'active', '${TB}'), ('${U.c1}', 'client', 'active', '${TC}'), ('${U.nomember}', 'client', 'active', '${TA}'),
      ('${U.noview}', 'client', 'active', '${TA}'), ('${U.d1}', 'client', 'active', '${TD}'), ('${U.pending}', 'client', 'active', '${TB}');
    insert into public.client_memberships (client_id, user_id, status) values
      ('${TA}', '${U.a1}', 'approved'), ('${TA}', '${U.a2}', 'approved'), ('${TB}', '${U.b1}', 'approved'), ('${TC}', '${U.c1}', 'approved'),
      ('${TA}', '${U.noview}', 'approved'), ('${TD}', '${U.d1}', 'approved'), ('${TB}', '${U.pending}', 'pending');
    insert into public.client_permission_sets (user_id, permissions) values ('${U.noview}', '{"projects": {"view": false}}');`);
  await adminRpc('save_client_laravel_link', { p_tenant_id: TA, p_department: 'trademark', p_laravel_client_id: 101, p_laravel_client_name: 'Acme Trading Co.' });
  await adminRpc('save_client_laravel_link', { p_tenant_id: TB, p_department: 'trademark', p_laravel_client_id: 102, p_laravel_client_name: 'Rose Tech' });
  await adminRpc('save_client_laravel_link', { p_tenant_id: TD, p_department: 'patent', p_laravel_client_id: 5, p_laravel_client_name: 'Patent Only' });

  const logs = []; const origError = console.error; console.error = (...args) => logs.push(args.map(String).join(' '));

  console.log('-- access');
  currentUser = null;
  await expect('logged out', '', 401);
  currentUser = U.nomember;
  await expect('client without an approved membership', '', 403, b => typeof b.error === 'string' && !('data' in b));
  currentUser = U.pending;
  await expect('client with only a pending membership', '', 403);
  currentUser = U.noview;
  await expect('client without projects.view', '', 403);
  currentUser = U.admin;
  await expect('administrator (no client tenant, documented 403)', '', 403);
  check('no Laravel call for refused callers', projectCalls().length === 0, String(projectCalls().length));

  console.log('-- tenant isolation');
  currentUser = U.a1;
  const a = await expect('tenant A', '', 200, b => contractShape(b) && b.linked.trademark && !b.linked.patent && !b.linked.litigation
    && b.data.map(r => r.id).join() === '5001,5002,5003' && b.meta.total === 3 && b.meta.page === 1 && b.meta.per_page === 10 && b.unavailable.length === 0);
  const lastA = projectCalls().at(-1).url.searchParams;
  check('Laravel called with A\'s linked id and trademark only', lastA.get('client_id') === '101' && lastA.get('department') === 'trademark' && lastA.get('source') === 'client_projects');
  check('rows have exactly the contract keys', a.data?.every(r => JSON.stringify(Object.keys(r)) === JSON.stringify(ROW_KEYS)), JSON.stringify(a.data?.[0]));
  const first = a.data?.[0] ?? {};
  check('text runs through toPlainText', first.name === 'ACME Gold', first.name);
  check('document names are basenames only', JSON.stringify(first.documents) === JSON.stringify([{ name: 'office-action.pdf', date: '2026-02-03' }, { name: 'poa.pdf', date: null }, { name: 'b.pdf', date: null }]), JSON.stringify(first.documents));
  check('no / or \\ in any document name', a.data?.every(r => r.documents.every(d => !/[\\/]/.test(d.name))));
  check('timeline: status events only, no changed_by', JSON.stringify(first.timeline) === JSON.stringify([{ kind: 'status', from: 'Filed', to: 'Under Examination', date: '2026-02-01', due_date: '2026-03-01' }]), JSON.stringify(first.timeline));
  check('no forbidden text in the response', !/STAFF SECRET|Staff Person|secret-folder|stored|added_by|client_comments/.test(JSON.stringify(a)));
  currentUser = U.b1;
  await expect('tenant B', '', 200, b => contractShape(b) && b.linked.trademark && b.data.map(r => r.id).join() === '6001' && b.meta.total === 1);
  check('Laravel called with B\'s linked id', projectCalls().at(-1).url.searchParams.get('client_id') === '102');
  currentUser = U.a2;
  await expect('second user of tenant A sees A only', '', 200, b => b.data.map(r => r.id).join() === '5001,5002,5003');

  console.log('-- unlinked and patent-only tenants');
  let before = projectCalls().length;
  currentUser = U.c1;
  await expect('unlinked tenant: 0 rows', '', 200, b => contractShape(b) && !b.linked.trademark && !b.linked.patent && b.data.length === 0 && b.meta.total === 0 && b.unavailable.length === 0);
  currentUser = U.d1;
  await expect('patent-only tenant: linked.patent, no rows yet', '', 200, b => contractShape(b) && b.linked.patent && !b.linked.trademark && b.data.length === 0 && b.unavailable.length === 0);
  check('no Laravel call for unlinked / patent-only tenants', projectCalls().length === before, String(projectCalls().length - before));

  console.log('-- browser tampering is ignored');
  currentUser = U.a1;
  before = projectCalls().length;
  await expect('?client_id=102&tenant_id=B&department=patent', `client_id=102&tenant_id=${TB}&department=patent&laravel_client_id=102`, 200,
    b => b.linked.trademark && b.data.map(r => r.id).join() === '5001,5002,5003');
  check('tampered request served from cache or with A\'s id only', projectCalls().slice(before).every(c => c.url.searchParams.get('client_id') === '101' && c.url.searchParams.get('department') === 'trademark'));
  await expect('tampering with a fresh page still uses A\'s id', `page=1&per_page=2&client_id=102&department=litigation&source=all`, 200,
    b => b.data.map(r => r.id).join() === '5001,5002' && b.meta.per_page === 2 && b.meta.total === 3);
  const tamperCall = projectCalls().at(-1).url.searchParams;
  check('upstream query only has source, department, client_id, page, per_page', [...tamperCall.keys()].join() === 'source,department,client_id,page,per_page' && tamperCall.get('client_id') === '101', [...tamperCall].join('&'));

  console.log('-- validation, pagination, search');
  before = projectCalls().length;
  await expect('page=0', 'page=0', 400);
  await expect('per_page=101', 'per_page=101', 400);
  await expect('per_page=abc', 'per_page=abc', 400);
  await expect('page=1.5', 'page=1.5', 400);
  await expect('search over 100 chars', 'search=' + 'a'.repeat(101), 400);
  check('no Laravel call for invalid input', projectCalls().length === before);
  await expect('page 2 of 2 with search', 'page=2&per_page=1&search=acme', 200, b => b.data.map(r => r.id).join() === '5002' && b.meta.page === 2 && b.meta.per_page === 1 && b.meta.total === 2);
  const searched = projectCalls().at(-1).url.searchParams;
  check('page, per_page and search are forwarded', searched.get('page') === '2' && searched.get('per_page') === '1' && searched.get('search') === 'acme');
  await expect('blank search is no search', 'search=%20%20', 200, b => b.meta.total === 3);

  console.log('-- signature covers the query (D10)');
  const signedCall = projectCalls().at(-1);
  check('X-QUERY-HASH sent and the six-line signature verifies', 'X-QUERY-HASH' in signedCall.headers && laravelVerify(signedCall.url, signedCall.headers) === null);
  const tampered = new URL(signedCall.url); tampered.searchParams.set('client_id', '102');
  check('changed client_id fails verification', laravelVerify(tampered, signedCall.headers) === 'Invalid query signature.');
  const withoutHash = { ...signedCall.headers }; delete withoutHash['X-QUERY-HASH'];
  check('dropping X-QUERY-HASH fails verification (no downgrade)', laravelVerify(signedCall.url, withoutHash) === 'Invalid signature.');
  const vector = new URLSearchParams(); for (const [k, v] of [['source', 'client_projects'], ['department', 'trademark'], ['client_id', '5'], ['page', '1'], ['per_page', '10'], ['search', "Acme & Co* ü's (1)!~"]]) vector.append(k, v);
  check('canonical query matches the PHP test vector', canonicalQuery(vector) === 'source=client_projects&department=trademark&client_id=5&page=1&per_page=10&search=Acme%20%26%20Co%2A%20%C3%BC%27s%20%281%29%21~', canonicalQuery(vector));
  check('Node canonical == PHP canonical of the raw query sent', phpCanonical(signedCall.url.search.slice(1)) === canonicalQuery(signedCall.url.searchParams));
  calls.length = 0;
  await laravelGet('trademark_clients');
  check('existing callers unchanged: no X-QUERY-HASH, five-line signature verifies', !('X-QUERY-HASH' in calls[0].headers) && laravelVerify(calls[0].url, calls[0].headers) === null);

  console.log('-- cache and link removal');
  currentUser = U.a1;
  before = projectCalls().length;
  await expect('repeat request', '', 200, b => b.data.length === 3);
  check('served from the 5-minute server cache (no Laravel call)', projectCalls().length === before);
  await adminRpc('remove_client_laravel_link', { p_tenant_id: TA, p_department: 'trademark' });
  await expect('link removed: no rows at once (cache warm)', '', 200, b => contractShape(b) && !b.linked.trademark && b.data.length === 0 && b.meta.total === 0);
  check('no Laravel call after removal', projectCalls().length === before);
  currentUser = U.b1;
  await expect('tenant B unaffected', '', 200, b => b.data.map(r => r.id).join() === '6001');

  console.log('-- Laravel failures');
  for (const mode of ['down', 'refuse', 'error500']) {
    laravelMode = mode; logs.length = 0;
    await expect(`Laravel ${mode}: unavailable`, `search=${mode}`, 200, b => contractShape(b) && b.linked.trademark && b.data.length === 0 && b.meta.total === 0 && JSON.stringify(b.unavailable) === '["trademark"]');
    const logged = logs.join('\n');
    check(`Laravel ${mode}: logged on the server without secrets`, /laravel-projects: trademark unavailable/.test(logged)
      && ![process.env.LARAVEL_API_KEY, 'BEGIN PRIVATE KEY', privateKey.split('\n')[1]].some(s => logged.includes(s)), logged);
  }
  laravelMode = 'up';
  await expect('failures are not cached: retry works', 'search=down', 200, b => b.unavailable.length === 0 && b.linked.trademark);

  console.error = origError;
  console.log(`\n${pass} passed, ${fail} failed`);
  process.exitCode = fail ? 1 : 0;
})().catch(e => { console.error('HARNESS ERROR', e); process.exitCode = 1; });

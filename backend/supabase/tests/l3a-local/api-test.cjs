// End-to-end L3a phase 1 API test: real Next.js route handlers + real migration in PGlite.
// Supabase client is faked so every query runs as the right Postgres role with JWT claims (RLS applies).
// Laravel is stubbed with fixed lists. Nothing touches Supabase, Laravel or production.
const path = require('path'), fs = require('fs'), Module = require('module');
const FRONT = process.argv[2], STUB = process.argv[3], MIG = process.argv[4];
const ts = require(require.resolve('typescript', { paths: [FRONT] }));
const { PGlite } = require('@electric-sql/pglite');
const db = new PGlite();
let currentUser = null; // auth user id or null (logged out)
let laravelDown = false;
const LARAVEL = {
  trademark_clients: [{ id: 101, client_name: 'Acme Trading Co.', country: 'Saudi Arabia' }, { id: 102, client_name: 'Rose Tech', country: 'UAE' }, { id: 103, client_name: 'Orion Patents', country: null }],
  patent_clients: [{ id: 5, client_name: 'Acme Trading' }],
  litigation_clients: [{ id: 7, client_name: 'Acme Legal' }],
};

// ---- fake Supabase server client --------------------------------------------------------------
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
  const where = [], params = []; let cols = '*', order = '';
  const builder = {
    select(c) { cols = c.split(',').map(s => s.trim()).join(', '); return builder; },
    eq(c, v) { params.push(v); where.push(`${c} = $${params.length}`); return builder; },
    is(c, v) { where.push(`${c} is ${v === null ? 'null' : 'not null'}`); return builder; },
    order(c) { order = ` order by ${c}`; return builder; },
    sql() { return `select ${cols} from public.${table}${where.length ? ' where ' + where.join(' and ') : ''}${order}`; },
    async maybeSingle() { const r = await asCaller(builder.sql(), params); return { data: r.data ? r.data[0] ?? null : null, error: r.error }; },
    async single() { const r = await asCaller(builder.sql(), params); return r.error ? r : r.data.length === 1 ? { data: r.data[0], error: null } : { data: null, error: { code: 'PGRST116', message: 'not one row' } }; },
    then(res, rej) { return asCaller(builder.sql(), params).then(res, rej); },
  };
  return builder;
}
const fakeClient = {
  auth: { async getUser() { return { data: { user: currentUser ? { id: currentUser } : null }, error: currentUser ? null : { message: 'no session' } }; } },
  from,
  async rpc(name, args) {
    const keys = Object.keys(args);
    const r = await asCaller(`select public.${name}(${keys.map((k, i) => `${k} => $${i + 1}`).join(', ')}) as result`, keys.map(k => args[k]));
    return r.error ? { data: null, error: r.error } : { data: r.data[0].result, error: null };
  },
};

// ---- module loading: transpile TS on require; stub server.ts and laravel-api.ts ----------------
class LaravelApiError extends Error { constructor(message, status) { super(message); this.status = status; } }
const stubs = {
  [path.join(FRONT, 'src/lib/supabase/server.ts')]: { createServerClient: async () => fakeClient, createAdminClient: () => { throw Error('admin client not allowed in this test'); } },
  [path.join(FRONT, 'src/lib/laravel-api.ts')]: {
    LaravelApiError,
    async laravelGet(source) { if (laravelDown) throw new LaravelApiError('Unable to reach the Laravel API. Please try again later.', 503); return { data: LARAVEL[source] ?? [] }; },
  },
};
const origResolve = Module._resolveFilename;
Module._resolveFilename = function (request, parent, ...rest) {
  if (request.startsWith('.') && parent?.filename?.endsWith('.ts')) {
    const base = path.resolve(path.dirname(parent.filename), request);
    for (const candidate of [base, base + '.ts', base + '.tsx', path.join(base, 'index.ts')]) if (fs.existsSync(candidate) && fs.statSync(candidate).isFile()) return candidate;
  }
  return origResolve.call(this, request, parent, ...rest);
};
const origLoad = Module._load;
Module._load = function (request, parent, ...rest) {
  const resolved = (() => { try { return Module._resolveFilename(request, parent); } catch { return null; } })();
  if (resolved && stubs[path.normalize(resolved)]) return stubs[path.normalize(resolved)];
  return origLoad.call(this, request, parent, ...rest);
};
require.extensions['.ts'] = (module, filename) => {
  const out = ts.transpileModule(fs.readFileSync(filename, 'utf8'), { compilerOptions: { module: 1, target: 9, esModuleInterop: true, jsx: 4 }, fileName: filename }).outputText;
  module._compile(out, filename);
};
const nextPaths = { paths: [FRONT] };
const { NextRequest } = require(require.resolve('next/server', nextPaths));
const zodPath = require.resolve('zod', nextPaths), nextServerPath = require.resolve('next/server', nextPaths); const origZodResolve = Module._resolveFilename;
Module._resolveFilename = function (request, parent, ...rest) { if (request === 'zod') return zodPath; if (request === 'next/server') return nextServerPath; return origZodResolve.call(this, request, parent, ...rest); };

const clientsRoute = require(path.join(FRONT, 'app/api/admin/laravel-clients/route.ts'));
const linksRoute = require(path.join(FRONT, 'app/api/admin/tenants/[id]/laravel-links/route.ts'));
const linkRoute = require(path.join(FRONT, 'app/api/admin/tenants/[id]/laravel-links/[department]/route.ts'));

// ---- helpers ----------------------------------------------------------------------------------
const U = { admin: 'a0000000-0000-4000-8000-000000000001', suspended: 'a0000000-0000-4000-8000-000000000002', sub: 'a0000000-0000-4000-8000-000000000003', client1: 'a0000000-0000-4000-8000-000000000004', nomember: 'a0000000-0000-4000-8000-000000000007' };
const T1 = 'c0000000-0000-4000-8000-000000000001', T2 = 'c0000000-0000-4000-8000-000000000002', TX = 'c0000000-0000-4000-8000-0000000000ff';
const ctx = (id, department) => ({ params: Promise.resolve(department ? { id, department } : { id }) });
const call = {
  list: (q) => clientsRoute.GET(new NextRequest('http://localhost/api/admin/laravel-clients?' + q)),
  links: (id) => linksRoute.GET(new Request('http://localhost/x'), ctx(id)),
  put: (id, dept, body) => linkRoute.PUT(new Request('http://localhost/x', { method: 'PUT', body: typeof body === 'string' ? body : JSON.stringify(body) }), ctx(id, dept)),
  del: (id, dept) => linkRoute.DELETE(new Request('http://localhost/x', { method: 'DELETE' }), ctx(id, dept)),
};
let pass = 0, fail = 0;
async function expect(label, promise, status, check) {
  const res = await promise; const body = await res.json().catch(() => ({}));
  const ok = res.status === status && (!check || check(body));
  ok ? pass++ : fail++;
  console.log(`${ok ? 'PASS' : 'FAIL'} ${label}: ${res.status}${ok ? '' : ' ' + JSON.stringify(body).slice(0, 160)}`);
  return body;
}
const count = async (sql) => Number((await db.query(sql)).rows[0].n);

(async () => {
  await db.exec(fs.readFileSync(STUB, 'utf8')); await db.exec(fs.readFileSync(MIG, 'utf8'));
  await db.exec(`
    insert into auth.users (id) values ('${U.admin}'), ('${U.suspended}'), ('${U.sub}'), ('${U.client1}'), ('${U.nomember}');
    insert into public.clients (id, company_name, email, phone, client_type, address, country_id) values
      ('${T1}', 'Acme Trading', 'a@x.invalid', '+0 1', 'Corporate', 'Addr 1', (select id from public.countries limit 1)),
      ('${T2}', 'Rose Tech LLC', 'b@x.invalid', '+0 2', 'Corporate', 'Addr 2', (select id from public.countries limit 1));
    insert into public.profiles (id, role, status, client_id) values
      ('${U.admin}', 'administrator', 'active', null), ('${U.suspended}', 'administrator', 'suspended', null),
      ('${U.sub}', 'sub_administrator', 'active', null), ('${U.client1}', 'client', 'active', '${T1}'), ('${U.nomember}', 'client', 'active', '${T1}');
    insert into public.client_memberships (client_id, user_id, membership_role, status) values ('${T1}', '${U.client1}', 'company_admin', 'approved');`);

  console.log('-- logged out');
  currentUser = null;
  await expect('list 401', call.list('department=trademark'), 401);
  await expect('links 401', call.links(T1), 401);
  await expect('put 401', call.put(T1, 'trademark', { laravel_client_id: 101 }), 401);
  await expect('delete 401', call.del(T1, 'trademark'), 401);

  console.log('-- client (own tenant)');
  currentUser = U.client1;
  await expect('list 403', call.list('department=trademark'), 403);
  await expect('links 403', call.links(T1), 403);
  await expect('put own tenant 403', call.put(T1, 'trademark', { laravel_client_id: 101 }), 403);
  await expect('delete 403', call.del(T1, 'trademark'), 403);

  console.log('-- suspended administrator');
  currentUser = U.suspended;
  await expect('put 403', call.put(T1, 'trademark', { laravel_client_id: 101 }), 403);

  console.log('-- sub_administrator (read only)');
  currentUser = U.sub;
  await expect('list 200', call.list('department=trademark&q=acme'), 200, b => b.data.length === 1);
  await expect('links 200, can_edit false', call.links(T1), 200, b => b.can_edit === false);
  await expect('put 403', call.put(T1, 'trademark', { laravel_client_id: 101 }), 403);
  await expect('delete 403', call.del(T1, 'trademark'), 403);

  console.log('-- administrator: validation');
  currentUser = U.admin;
  await expect('bad department 400', call.put(T1, 'accounting', { laravel_client_id: 101 }), 400);
  await expect('bad tenant id 400', call.put('not-a-uuid', 'trademark', { laravel_client_id: 101 }), 400);
  await expect('missing body 400', call.put(T1, 'trademark', 'oops'), 400);
  await expect('string id 400', call.put(T1, 'trademark', { laravel_client_id: '101' }), 400);
  await expect('negative id 400', call.put(T1, 'trademark', { laravel_client_id: -1 }), 400);
  await expect('browser-supplied name refused 400', call.put(T1, 'trademark', { laravel_client_id: 101, laravel_client_name: 'Evil Corp' }), 400);
  await expect('unknown Laravel id 404', call.put(T1, 'trademark', { laravel_client_id: 999 }), 404);
  await expect('unknown company 404', call.put(TX, 'trademark', { laravel_client_id: 101 }), 404);
  laravelDown = true;
  await expect('Laravel down 503 (no link saved)', call.put(T1, 'trademark', { laravel_client_id: 101 }), 503);
  laravelDown = false;
  console.log('   links after refused requests:', await count('select count(*) n from public.client_laravel_links'));

  console.log('-- administrator: suggestions never link');
  await expect('suggestions for Acme Trading', call.list(`department=trademark&tenant_id=${T1}`), 200, b => b.data[0]?.id === 101 && b.data[0].score >= 0.6 && !b.data.some(c => c.id === 102));
  console.log('   links after suggestions:', await count('select count(*) n from public.client_laravel_links'));

  console.log('-- administrator: link, duplicate, change, departments, remove');
  await expect('link T1 trademark 101', call.put(T1, 'trademark', { laravel_client_id: 101 }), 200, b => b.data.laravel_client_name === 'Acme Trading Co.');
  console.log('   stored name comes from Laravel:', (await db.query(`select laravel_client_name from public.client_laravel_links where tenant_id='${T1}' and deleted_at is null`)).rows[0].laravel_client_name);
  await expect('duplicate 101 for T2 → 409', call.put(T2, 'trademark', { laravel_client_id: 101 }), 409, b => b.error === 'This Laravel client is already linked to another company.');
  await expect('link T2 trademark 102', call.put(T2, 'trademark', { laravel_client_id: 102 }), 200);
  await expect('link T1 patent 5', call.put(T1, 'patent', { laravel_client_id: 5 }), 200);
  await expect('link T1 litigation 7', call.put(T1, 'litigation', { laravel_client_id: 7 }), 200);
  await expect('patent id 5 not in trademark list → 404', call.put(T2, 'trademark', { laravel_client_id: 5 }), 404);
  await expect('links T1 = 3, can_edit true', call.links(T1), 200, b => b.data.length === 3 && b.can_edit === true && b.data.every(l => l.department));
  await expect('links T2 = 1', call.links(T2), 200, b => b.data.length === 1 && b.data[0].laravel_client_id === 102);
  await expect('change T1 trademark 101 → 103', call.put(T1, 'trademark', { laravel_client_id: 103 }), 200);
  await expect('remove T1 litigation', call.del(T1, 'litigation'), 200);
  await expect('remove again 404', call.del(T1, 'litigation'), 404);

  console.log('-- client reads its own links directly (RLS, used by phase 3)');
  currentUser = U.client1;
  const own = await fakeClient.from('client_laravel_links').select('tenant_id,department').is('deleted_at', null);
  const ownOk = own.data.length === 2 && own.data.every(r => r.tenant_id === T1);
  ownOk ? pass++ : fail++; console.log(`${ownOk ? 'PASS' : 'FAIL'} client 1 sees only its 2 live links via RLS (${own.data.length})`);

  currentUser = U.nomember;
  const none = await fakeClient.from('client_laravel_links').select('tenant_id').is('deleted_at', null);
  const noneOk = none.data.length === 0;
  noneOk ? pass++ : fail++; console.log(`${noneOk ? 'PASS' : 'FAIL'} client with profiles.client_id but no approved membership sees 0 links (${none.data.length})`);
  await expect('no-membership client list 403', call.list('department=trademark'), 403);

  const audits = (await db.query(`select action, count(*)::int n from public.audit_logs where entity_type='client_laravel_link' group by action order by action`)).rows;
  const auditOk = JSON.stringify(audits) === JSON.stringify([{ action: 'create', n: 4 }, { action: 'delete', n: 1 }, { action: 'update', n: 1 }]);
  auditOk ? pass++ : fail++; console.log(`${auditOk ? 'PASS' : 'FAIL'} audit rows: ${JSON.stringify(audits)}`);
  console.log(`\n${pass} passed, ${fail} failed`);
  process.exitCode = fail ? 1 : 0;
})().catch(e => { console.error('HARNESS ERROR', e); process.exitCode = 1; });

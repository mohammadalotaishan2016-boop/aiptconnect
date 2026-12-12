// Usage: node run.cjs <stub.sql> <migration.sql> <test.sql>  — runs everything in an in-memory PGlite database.
const { PGlite } = require('@electric-sql/pglite'); const fs = require('fs');
(async () => {
  const [stub, migration, test] = process.argv.slice(2).map(f => fs.readFileSync(f, 'utf8'));
  const db = new PGlite();
  await db.exec(stub); console.log('stub: ok');
  await db.exec(migration); console.log('migration: applied');
  await db.exec(migration); console.log('migration: applied again (idempotent)');
  try {
    const results = await db.exec(test);
    const row = results.flatMap(r => r.rows || []).find(r => r.checks);
    console.log('test:', row ? row.checks : 'no Passed row');
    const left = await db.query("select (select count(*) from public.client_laravel_links) as links, (select count(*) from public.audit_logs) as audits, (select count(*) from auth.users) as users");
    console.log('after ROLLBACK, rows left:', JSON.stringify(left.rows[0]));
  } catch (e) { console.log('TEST FAILED:', e.message); process.exitCode = 1; }
})();

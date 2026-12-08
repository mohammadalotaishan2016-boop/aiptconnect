// L1c local check: a real client login loads /client-dashboard/requirements from Laravel.
// Credentials come only from env vars (never printed):
//   CHECK_CLIENT_EMAIL, CHECK_CLIENT_PASSWORD, optional CHECK_ORIGIN (default http://localhost:3000),
//   optional CHECK_SCREENSHOT (path for a PNG of the page).
const assert = require('node:assert/strict');
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const origin = process.env.CHECK_ORIGIN || 'http://localhost:3000';
const email = process.env.CHECK_CLIENT_EMAIL, password = process.env.CHECK_CLIENT_PASSWORD;
if (!email || !password) { console.error('Set CHECK_CLIENT_EMAIL and CHECK_CLIENT_PASSWORD first.'); process.exit(2); }

(async () => {
  const browser = await chromium.launch();
  const page = await browser.newPage();
  try {
    await page.goto(`${origin}/login`, { waitUntil: 'domcontentloaded', timeout: 120000 });
    await page.locator('#email').fill(email);
    await page.locator('#password').fill(password);
    await page.locator('button[type="submit"]').click();
    await page.waitForURL(url => !url.pathname.startsWith('/login') || url.pathname.startsWith('/login/waiting'), { timeout: 60000 });
    if (page.url().includes('/login/waiting')) throw Error('Login is waiting for device approval (device limit reached). Approve it or free a device, then rerun.');
    console.log('login ok ->', new URL(page.url()).pathname);

    const apiResponse = page.waitForResponse(r => r.url().includes('/api/client/requirements'), { timeout: 60000 });
    await page.goto(`${origin}/client-dashboard/requirements`, { waitUntil: 'domcontentloaded', timeout: 120000 });
    const response = await apiResponse;
    const body = await response.json().catch(() => ({}));
    console.log('GET /api/client/requirements ->', response.status(), body.error ? `error: ${body.error}` : `${(body.data || []).length} rows`);
    assert.equal(response.status(), 200, 'API did not return 200');
    assert.ok(Array.isArray(body.data) && body.data.length > 0, 'API returned no rows');

    const cards = page.locator('.requirements-card');
    await cards.first().waitFor({ timeout: 30000 });
    console.log('cards on page 1:', await cards.count(), '|', (await page.locator('.requirements-toolbar p').innerText()).trim());

    const country = body.data[0].country?.name;
    if (country) {
      await page.getByRole('searchbox').fill(country);
      await page.waitForTimeout(300);
      console.log(`search "${country}":`, (await page.locator('.requirements-toolbar p').innerText()).trim());
      await page.getByRole('searchbox').fill('');
    }
    console.log('pagination:', (await page.locator('.requirements-pagination span').innerText().catch(() => 'n/a')).trim());
    if (process.env.CHECK_SCREENSHOT) { await page.screenshot({ path: process.env.CHECK_SCREENSHOT, fullPage: true }); console.log('screenshot saved'); }
    console.log('PASS');
  } catch (cause) {
    console.error('FAIL:', cause instanceof Error ? cause.message : cause);
    process.exitCode = 1;
  } finally { await browser.close(); }
})();

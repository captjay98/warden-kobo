import { expect, test, type Browser, type Page } from '@playwright/test';
import { assertOnlyOwnHosts, base, connectToken, judgeSession, mcp, noCors, watchHosts } from './support';

// Runs only against input-run (WK_LIVE_APP); the other app has no such screens.
test.skip((process.env.WK_LIVE_APP ?? 'waybill-safe') !== 'input-run', 'runs only with WK_LIVE_APP=input-run');

// Tasks 11.7 and the MCP half of it against the deployed InputRun: a real agent draft through Nova 2 Lite, approve, dispatch with an
// S3 photo, arrive, release; a farmer, the owner-created mill account and the owner-created haulage driver on the live workspace;
// and the MCP door over HTTPS.
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');
const out = (k: string, v: unknown) => console.log(`LIVE ${k}: ${typeof v === 'string' ? v : JSON.stringify(v)}`);
const REQUEST = 'Draft the order now: 10 bags of layer feed from Kano Feed Mill, standard delivery, under ₦190,000. Do not ask me questions, just draft it.';
const NO_AI = 'No AI model is available on this server, so the agent is off.';

async function ask(page: Page, text: string) {
    await page.goto('/chat');
    await page.getByLabel('What do you need?').fill(text);
    await page.getByRole('button', { name: 'Ask the agent' }).click();
}

test('plain HTTP is refused with 403, not redirected', async () => {
    const res = await fetch(base().replace('https://', 'http://') + '/', { redirect: 'manual' });
    out('http-plain-status', res.status);
    expect(res.status).toBe(403);
    const m = await fetch(base().replace('https://', 'http://') + '/mcp/input-run', { method: 'POST', redirect: 'manual', headers: { 'content-type': 'application/json' }, body: '{}' });
    out('http-plain-mcp-status', m.status);
    expect(m.status).toBe(403);
});

test('judge: real agent draft through Nova 2 Lite, approve, dispatch with an S3 photo, arrive, release; then the MCP door', async ({ page }) => {
    const hosts = new Set<string>();
    watchHosts(page, hosts);
    const judge = await judgeSession(page);
    await expect(page).toHaveURL(/console|orders|chat/);

    // The agent, live
    const t0 = Date.now();
    // The fixed judge's chat keeps earlier runs' turns, and the chat shows only the last few, so counts do not grow:
    // wait for an 'Open the order' link whose href was not there before the request.
    await page.goto('/chat');
    const links = page.getByRole('link', { name: 'Open the order' });
    const hrefsBefore = new Set(await links.evaluateAll((as) => as.map((a) => a.getAttribute('href'))));
    await ask(page, REQUEST);
    await expect.poll(async () => (await links.evaluateAll((as) => as.map((a) => a.getAttribute('href')))).some((h) => !hrefsBefore.has(h)), { timeout: 120_000 }).toBe(true);
    await expect(page.getByText('Searched the Sample Feed Mill Catalog').last()).toBeVisible();
    const hrefs = await links.evaluateAll((as) => as.map((a) => a.getAttribute('href')));
    const newHref = hrefs.find((h) => !hrefsBefore.has(h)) as string;
    out('agent-seconds', ((Date.now() - t0) / 1000).toFixed(1));
    await page.goto(newHref);
    await page.getByRole('button', { name: 'Approve this exact order' }).click();
    await expect(page.getByRole('heading', { name: /Your ₦[\d,]+ is held/ })).toBeVisible({ timeout: 60_000 });
    out('agent-order-held', await page.getByRole('heading', { name: /is held/ }).innerText());
    // The reference: the newest order the judge's own AI door lists (no screen of the judge's workspace lists it).
    const token = await connectToken(page);
    const ai = mcp('/mcp/input-run', token);
    const listed = (await ai.call('list_my_orders', {})).data.orders as { order_ref: string; state: string }[];
    out('list_my_orders', listed.map((o) => ({ ref: o.order_ref, state: o.state })));
    const ref = listed[0].order_ref;

    const put = page.waitForResponse((r) => r.request().method() === 'PUT' && /amazonaws\.com/.test(r.url()), { timeout: 60_000 });
    await page.goto(`/orders/${ref}/dispatch`);
    await page.setInputFiles('#photo', { name: 'ticket.png', mimeType: 'image/png', buffer: png });
    const s3 = await put;
    out('photo-s3-put', { status: s3.status(), host: new URL(s3.url()).host });
    expect(s3.ok()).toBe(true);
    await page.getByLabel(/sealed/i).check();
    await page.getByLabel(/phone/i).fill('08012345678');
    await page.getByRole('button', { name: 'Record dispatch' }).click();
    await expect(page.getByText('The load is on its way')).toBeVisible({ timeout: 60_000 });
    await page.goto(`/orders/${ref}/job`);
    await page.getByRole('button', { name: /Log arrival/ }).click();
    await expect(page.getByText('Arrival logged')).toBeVisible({ timeout: 60_000 });
    await page.goto(`/orders/${ref}/gate`);
    await page.getByRole('button', { name: 'Show my codes' }).click();
    const cell = page.locator('.wk-code-card--release .wk-code-card__cell');
    await expect(cell).toHaveText(/^\d{4}$/);
    const release = (await cell.innerText()).trim();
    await page.goto(`/orders/${ref}/code`);
    await page.locator('#code').fill(release);
    await page.getByRole('button', { name: 'Enter code' }).click();
    await expect(page.getByText(/Released/)).toBeVisible({ timeout: 60_000 });
    out('agent-order-released', ref);

    // --- the MCP door
    const init = await ai.initialize();
    out('mcp-initialize-status', init.status);
    expect(init.status).toBe(200);
    expect(noCors(init.headers)).toBe(true);
    const pre = await fetch(ai.endpoint, { method: 'OPTIONS', headers: { origin: 'https://evil.example', 'access-control-request-method': 'POST' } });
    out('mcp-options', { status: pre.status, cors: !noCors(pre.headers) });
    expect(noCors(pre.headers)).toBe(true);
    expect((await mcp('/mcp/input-run', null).initialize()).status).toBe(401);
    const tools = (await ai.listTools()).json.result.tools.map((t: { name: string }) => t.name).sort();
    out('mcp-tools', tools);
    const search = (await ai.call('search_catalog', { query: 'layer feed' })).data;
    const kano = search.items.find((i: any) => i.mill === 'Kano Feed Mill');
    const offers = (await ai.call('compare_offers', { item_query: 'layer feed', qty: 10 })).data.offers;
    out('compare_offers', offers.map((o: any) => ({ mill: o.mill, total: o.order_total, catalog: o.catalog })));
    expect(offers[0].catalog).toBe('Sample Feed Mill Catalog');
    const line = { lines: [{ catalog_item_id: kano.catalog_item_id, qty: 10 }], delivery_option: 'standard' };
    const draft = (await ai.call('draft_order', line)).data;
    out('draft_order', { ref: draft.order_ref, total: draft.order_total });
    const revised = (await ai.call('revise_order', { order_ref: draft.order_ref, ...{ lines: [{ catalog_item_id: kano.catalog_item_id, qty: 5 }], delivery_option: 'standard' } })).data;
    out('revise_order', { total: revised.order_total, fingerprintChanged: revised.fingerprint !== draft.fingerprint });
    expect(revised.fingerprint).not.toBe(draft.fingerprint);
    const refused = await ai.call('search_catalog', { query: 'layer feed', supplier_payout_account: '0123456789' });
    out('unknown-field', refused.text.slice(0, 260));
    expect(refused.text).toContain('supplier_payout_account');
    const cancel = await ai.call('cancel_draft', { order_ref: revised.order_ref });
    out('cancel_draft', cancel.text.slice(0, 160));
    expect(cancel.text.toLowerCase()).toContain('cancel');
    const ledger = (await ai.call('verify_ledger', { ref })).data;
    out('verify_ledger', { ok: ledger.ok, checks: ledger.checks?.length });
    expect(ledger.ok).toBe(true);
    assertOnlyOwnHosts(hosts);
    out('hosts', [...hosts]);
    out('judge', judge);
});

const password = 'live-check-password-1';
const stamp = Date.now() % 100_000_000;
const phone = () => `080${String(stamp).padStart(8, '0')}`;

async function person(browser: Browser) {
    return (await browser.newContext({ baseURL: base() })).newPage();
}
async function signIn(page: Page, number: string, pw: string) {
    await page.goto('/sign-in');
    await page.getByLabel('Phone number').fill(number);
    await page.getByLabel(/^Password/).fill(pw);
    await page.getByRole('button', { name: 'Sign in' }).click();
    await page.waitForURL(/\/orders/, { timeout: 60_000 });
}
async function savePayout(page: Page, number: string) {
    await page.goto('/profile');
    await page.getByLabel('Bank code').fill('058');
    await page.getByLabel(/^Account number/).fill(number);
    await page.getByRole('button', { name: 'Save payout account' }).click();
    await expect(page.getByText('Saved')).toBeVisible({ timeout: 60_000 });
}

test('a new farmer, the owner-created mill account and the haulage driver run an order on the live workspace', async ({ browser }) => {
    test.setTimeout(420_000);
    const millPw = process.env.WK_LIVE_MILL_PASSWORD ?? '';
    const driverPw = process.env.WK_LIVE_HAULAGE_PASSWORD ?? '';
    test.skip(!millPw || !driverPw, 'set WK_LIVE_MILL_PASSWORD and WK_LIVE_HAULAGE_PASSWORD to run the staff order');
    const farmer = await person(browser);
    const mill = await person(browser);
    const driver = await person(browser);

    // The farmer signs up and verifies through the inbox (simulated SMS)
    const farmerPhone = phone();
    await farmer.goto('/sign-up');
    await farmer.getByLabel('Your name').fill('Live Farmer');
    await farmer.getByLabel('Phone number').fill(farmerPhone);
    await farmer.getByLabel(/^Password/).fill(password);
    await farmer.getByRole('button', { name: 'Sign up' }).click();
    await farmer.waitForURL(/verify-phone/, { timeout: 60_000 });
    await farmer.goto('/inbox');
    const code = /(\d{6})/.exec(await farmer.locator('.wk-inbox__body').first().innerText())?.[1];
    expect(code).toBeTruthy();
    await farmer.goto('/verify-phone');
    await farmer.getByLabel('6-digit code').fill(code!);
    await farmer.getByRole('button', { name: 'Verify' }).click();
    await farmer.waitForURL(/\/orders/, { timeout: 60_000 });
    out('member-signup', 'farmer verified through the inbox');

    await signIn(mill, '08030000201', millPw);
    await savePayout(mill, '0123456789');
    await signIn(driver, '08030000202', driverPw);
    await savePayout(driver, '0987654321');
    out('staff-sign-in', 'mill and haulage driver signed in with the owner-created accounts');

    // The mill invites the driver (idempotent: skip when already accepted)
    await mill.goto('/drivers');
    if (await mill.getByLabel('Driver phone number').count()) {
        await mill.getByLabel('Driver phone number').fill('08030000202');
        await mill.getByRole('button', { name: 'Send invite' }).click();
        await mill.waitForLoadState('networkidle');
        await driver.goto('/orders');
        const accept = driver.getByRole('button', { name: 'Accept' });
        if (await accept.count()) await accept.first().click();
    }

    await ask(farmer, REQUEST);
    const open = farmer.getByRole('link', { name: 'Open the order' }).last();
    await expect(open).toBeVisible({ timeout: 120_000 });
    await farmer.goto((await open.getAttribute('href')) as string);
    await farmer.getByRole('button', { name: 'Approve this exact order' }).click();
    await expect(farmer.getByRole('heading', { name: /is held/ })).toBeVisible({ timeout: 60_000 });
    await farmer.goto('/orders');
    const ref = ((await farmer.locator('a[href*="/orders/"]').first().getAttribute('href')) as string).split('/').pop()!;
    out('member-order', ref);

    await mill.goto(`/orders/${ref}/dispatch`);
    await mill.setInputFiles('#photo', { name: 'ticket.png', mimeType: 'image/png', buffer: png });
    await mill.waitForResponse((r) => r.request().method() === 'PUT' && /amazonaws\.com/.test(r.url()), { timeout: 60_000 });
    await mill.getByLabel(/sealed/i).check();
    await mill.getByLabel(/phone/i).fill('08012345678');
    await mill.getByRole('button', { name: 'Record dispatch' }).click();
    await expect(mill.getByText('The load is on its way')).toBeVisible({ timeout: 60_000 });
    await driver.goto(`/orders/${ref}/job`);
    await driver.getByRole('button', { name: /Log arrival/ }).click();
    await expect(driver.getByText('Arrival logged')).toBeVisible({ timeout: 60_000 });
    await farmer.goto(`/orders/${ref}/gate`);
    await farmer.getByRole('button', { name: 'Show my codes' }).click();
    const cell = farmer.locator('.wk-code-card--release .wk-code-card__cell');
    await expect(cell).toHaveText(/^\d{4}$/);
    const release = (await cell.innerText()).trim();
    await driver.goto(`/orders/${ref}/code`);
    await driver.locator('#code').fill(release);
    await driver.getByRole('button', { name: 'Enter code' }).click();
    await expect(driver.getByText(/Released/)).toBeVisible({ timeout: 60_000 });
    out('member-order-released', ref);
});

test('the agent is off with the plain message when no model is configured', async ({ page }) => {
    test.skip(process.env.WK_LIVE_EXPECT_NO_AI !== '1', 'run with WK_LIVE_EXPECT_NO_AI=1 after unsetting AGENT_MODEL');
    await judgeSession(page);
    await page.goto('/chat');
    await expect(page.getByLabel('What do you need?')).toBeDisabled();
    await expect(page.getByText(NO_AI).first()).toBeVisible({ timeout: 60_000 });
    out('no-ai-message', NO_AI);
});

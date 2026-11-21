// Rehearses docs/demo-script.md shot by shot against local dev servers (not the live apps: no access code).
// Run: WS=http://127.0.0.1:8301 IR=http://127.0.0.1:8302 node support/video-rehearsal.mjs
import { createRequire } from 'node:module';
import { mkdirSync, writeFileSync } from 'node:fs';
const require = createRequire(import.meta.url);
const { chromium } = require('@playwright/test');

const OUT = new URL('../../docs/evidence/video-rehearsal/', import.meta.url).pathname;
mkdirSync(OUT, { recursive: true });
const WS = process.env.WS, IR = process.env.IR;
const results = [];
const browser = await chromium.launch();

async function shot(page, id, desc, fn) {
    let status = 'PASS', note = '';
    try { note = (await fn()) ?? ''; } catch (e) { status = 'FAIL'; note = String(e.message).split('\n')[0].slice(0, 300); }
    await page.screenshot({ path: `${OUT}${id}.png` }).catch(() => {});
    results.push({ id, status, desc, note });
    console.log(id, status, note);
}

async function signUp(page, base, name) {
    await page.goto(`${base}/judge/signup`);
    await page.getByLabel('Access code').fill('rehearsal-local-code');
    await page.getByLabel('Judge name').fill(name);
    await page.getByLabel('Password').fill('password-one-e2e');
    await page.getByRole('button', { name: 'Enter the sandbox' }).click();
    await page.waitForURL('**/console', { timeout: 30000 });
}
const text = (page, t, o = {}) => page.getByText(t, { exact: false }).first().waitFor({ timeout: 15000, ...o });
const scenario = async (page, name, expects) => {
    await page.locator('#wk-drawer-breakit').getByRole('button', { name, exact: true }).click();
    const r = page.getByRole('region', { name: `${name} result` });
    await r.waitFor({ timeout: 25000 });
    const t = await r.innerText();
    for (const e of expects) if (!t.includes(e)) throw new Error(`missing "${e}" in: ${t.replace(/\s+/g, ' ').slice(0, 200)}`);
    await r.scrollIntoViewIfNeeded();
    return t.replace(/\s+/g, ' ').slice(0, 160);
};

// ---------- WaybillSafe ----------
{
    const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await ctx.newPage();
    await signUp(page, WS, 'RehearsalW' + Date.now().toString(36));
    await shot(page, 'B1', 'console + Break It drawer', async () => {
        await page.getByRole('button', { name: 'Break It' }).click();
        await page.locator('#wk-drawer-breakit').waitFor();
        return page.url();
    });
    await shot(page, 'B2', 'Duplicate webhook', () => scenario(page, 'Duplicate webhook', ['₦310,000', '₦155,000', 'duplicate, ignored']));
    await shot(page, 'B3', 'Price changed', () => scenario(page, 'Price changed after approval', ['₦154,000', '₦0', 'payload']));
    await shot(page, 'B4', 'Payout swapped (WaybillSafe)', () => scenario(page, 'Payout account swapped after approval', ['₦155,000', '₦0', 'payout_account']));
    await shot(page, 'W1', 'create deal', async () => {
        await page.getByRole('button', { name: 'Break It' }).click().catch(() => {});
        await page.getByRole('link', { name: /New deal/ }).first().click();
        await page.waitForURL('**/deals/new');
        await page.locator('#item').fill('Phone charger box');
        await page.locator('#price').fill('150000');
        await page.locator('#fee').fill('5000');
        const opt = async (sel, start) => (await page.locator(`${sel} option`).allInnerTexts()).find((o) => o.startsWith(start));
        await page.locator('#origin').selectOption({ label: await opt('#origin', 'Jibowu') });
        await page.locator('#destination').selectOption({ label: await opt('#destination', 'Kawo') });
        await page.waitForTimeout(1000);
        const body = await page.locator('body').innerText();
        if (!body.includes('155,000')) throw new Error('form total ₦155,000 not shown before create');
        await page.getByRole('button', { name: 'Create deal link' }).click();
        await page.waitForLoadState('networkidle');
        return page.url();
    });
    await page.goto(`${WS}/console`);
    await shot(page, 'W2', 'buyer pays into hold', async () => {
        await page.getByRole('tab', { name: 'Buyer' }).click().catch(async () => page.getByRole('button', { name: 'Buyer' }).first().click());
        await page.getByRole('button', { name: /Pay ₦155,000 into hold/ }).first().click();
        await page.waitForLoadState('networkidle');
        return 'paid';
    });
    const tab = async (n) => page.getByRole('tab', { name: n }).click().catch(async () => page.getByRole('button', { name: n }).first().click());
    await shot(page, 'W3', 'record dispatch', async () => {
        await tab('Online vendor');
        const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');
        const up = page.waitForResponse((r) => r.url().includes('upload-file'), { timeout: 15000 });
        await page.locator('#photo').setInputFiles({ name: 'ticket.png', mimeType: 'image/png', buffer: png });
        const upRes = await up;
        if (!upRes.ok()) throw new Error(`upload-file answered ${upRes.status()}: ${(await upRes.text()).slice(0, 120)}`);
        await text(page, 'Chosen: ticket.png');
        await page.waitForTimeout(2500); // let the Livewire upload finish
        await page.getByLabel('The parcel is sealed').check();
        await page.getByLabel(/phone/i).first().fill('08012345678');
        await page.getByRole('button', { name: 'Record dispatch' }).first().click();
        await text(page, 'The parcel is on its way');
    });
    await shot(page, 'W4', 'log arrival', async () => { await tab('Motor Park Driver'); await page.getByRole('button', { name: /Log arrival at Kawo/ }).first().click(); await page.waitForLoadState('networkidle'); });
    let code = '';
    await shot(page, 'W5', 'show codes', async () => {
        await tab('Buyer');
        await page.getByRole('button', { name: 'Show my codes' }).first().click();
        await text(page, 'Release Code');
        await text(page, 'Reject Code');
        await page.waitForFunction(() => /^\d{4}$/.test((document.querySelector('.wk-code-card--release .wk-code-card__digits')?.textContent ?? '').replace(/\s/g, '')), null, { timeout: 15000 });
        const rel = page.locator('.wk-code-card--release .wk-code-card__digits').first();
        code = (await rel.innerText()).replace(/\s/g, '');
        if (!/^\d{4}$/.test(code)) throw new Error('could not read 4-digit Release Code from screen');
        return 'codes visible (value not recorded)';
    });
    await shot(page, 'W6', 'release with keypad', async () => {
        await tab('Motor Park Driver');
        for (const d of code) await page.getByRole('button', { name: d, exact: true }).first().click();
        await page.getByRole('button', { name: /Enter code/ }).first().click();
        await page.waitForLoadState('networkidle');
        await page.waitForTimeout(3000);
        await text(page, 'Ledger');
        const t = await page.locator('body').innerText();
        if (!/complete|released|paid out|paid/i.test(t.replace(/Ledger tape/i, ''))) throw new Error('no completed state text: ' + t.replace(/\s+/g, ' ').slice(0, 250));
        return t.replace(/\s+/g, ' ').match(/(complete[^.]{0,60}|released[^.]{0,60}|paid out[^.]{0,60})/i)?.[0];
    });
    await page.goto(`${WS}/about`);
    await shot(page, 'C1-waybill', '/about honesty text', async () => { await text(page, 'sandbox'); });
    await ctx.close();
}

// ---------- InputRun ----------
{
    const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await ctx.newPage();
    await signUp(page, IR, 'RehearsalI' + Date.now().toString(36));
    await shot(page, 'I1', 'ask the agent', async () => {
        await page.getByRole('link', { name: /New order/ }).first().click();
        await page.waitForURL('**/chat');
        await page.locator('textarea, input[type=text]').first().fill('10 bags of layer feed under ₦190,000');
        await page.getByRole('button', { name: 'Ask the agent' }).click();
        await text(page, '187,000', { timeout: 30000 });
    });
    await shot(page, 'I2', 'approve exact order', async () => {
        await page.getByRole('link', { name: /Open the order|Review this order/ }).first().click().catch(async () => page.getByRole('button', { name: /Open the order/ }).click());
        await text(page, 'Sample Feed Mill Catalog');
        await text(page, 'Deal fingerprint');
        await page.getByRole('button', { name: 'Approve this exact order' }).first().click();
        await text(page, 'is held');
    });
    await page.goto(`${IR}/console`);
    await shot(page, 'I3', 'payout swap blocked', async () => {
        await page.getByRole('button', { name: 'Break It' }).click();
        return scenario(page, 'Payout account swapped after approval', ['₦187,000', '₦0', 'payout_account']);
    });
    await shot(page, 'I4', 'Connect your own AI', async () => {
        await page.getByRole('button', { name: 'Break It' }).click().catch(() => {});
        await page.getByRole('button', { name: 'Connect your own AI' }).click();
        const d = page.locator('[id^=wk-drawer]').filter({ hasText: 'Generate token' }).first();
        await d.getByLabel('Name this connection').fill('demo agent');
        await d.getByRole('button', { name: 'Generate token', exact: true }).click();
        await text(page, 'Kiro');
        await page.getByRole('tab', { name: 'Kiro' }).click().catch(() => page.getByText('Kiro', { exact: true }).first().click().catch(() => {}));
        const t = await page.locator('body').innerText();
        if (!/WK_MCP_TOKEN/.test(t)) throw new Error('Kiro snippet with WK_MCP_TOKEN not visible');
        if (!(await page.getByText('AI activity').first().count())) throw new Error('AI activity not found');
    });
    await ctx.close();
}
await browser.close();
writeFileSync(`${OUT}results.json`, JSON.stringify(results, null, 1));

import { expect, test, type Page } from '@playwright/test';
import { mcp, signUp } from '../support/app';
import { walkLog } from '../support/walk';

// Task 14.3: a judge walks InputRun in a real browser, every role from the console, every path and every deadline,
// at 1366x768 and at 360px, in light and dark. Each step is logged to docs/notes/walkthrough-log/ (local, gitignored).
const app = 'input-run';
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');
test.use({ actionTimeout: 15_000, navigationTimeout: 20_000, screenshot: 'only-on-failure' });
const runs = [
    { w: 1366, h: 768, scheme: 'light' }, { w: 360, h: 800, scheme: 'light' },
    { w: 1366, h: 768, scheme: 'dark' }, { w: 360, h: 800, scheme: 'dark' },
] as const;

const state = async (page: Page) => (await page.locator('#wk-deal-state .wk-chip, #wk-deal-state [class*=status-chip]').first().innerText()).trim();
const fresh = async (page: Page) => { await page.goto('/console'); await expect(page.getByText('Warden inspector')).toBeVisible(); return state(page); };
const tab = async (page: Page, name: string) => { await page.getByRole('tab', { name, exact: true }).click(); await page.waitForLoadState('networkidle'); };
const refreshTo = async (page: Page, name: string) => { await fresh(page); await tab(page, name); };
async function waitState(page: Page, re: RegExp) { await expect.poll(async () => state(page), { timeout: 20_000 }).toMatch(re); }

async function fund(page: Page) {
    await refreshTo(page, 'Farmer');
    await page.getByRole('button', { name: 'Approve this exact order' }).click();
    await expect(page.getByRole('heading', { name: /is held/ })).toBeVisible();
}
async function dispatch(page: Page) {
    await refreshTo(page, 'Feed Mill');
    const up = page.waitForResponse((r) => r.url().includes('upload-file') && r.ok(), { timeout: 15_000 });
    await page.setInputFiles('#photo', { name: 't.png', mimeType: 'image/png', buffer: png });
    await up;
    await page.getByLabel(/sealed/i).check();
    await page.getByLabel(/phone/i).fill('08012345678');
    await page.getByRole('button', { name: 'Record dispatch' }).click();
    await expect(page.getByText('The load is on its way')).toBeVisible();
}
async function arrive(page: Page) {
    await refreshTo(page, 'Haulage Truck Driver');
    await page.getByRole('button', { name: /Log arrival/ }).click();
    await expect(page.getByText('Arrival logged').first()).toBeVisible();
}
async function reveal(page: Page) {
    await refreshTo(page, 'Farmer');
    await page.getByRole('button', { name: 'Show my codes' }).click();
    const note = page.locator('#wk-codes-note');
    await expect(note).toBeVisible();
    return { release: (await note.locator('b').nth(0).innerText()).trim(), reject: (await note.locator('b').nth(1).innerText()).trim() };
}
async function enter(page: Page, code: string) {
    await tab(page, 'Haulage Truck Driver');
    await page.locator('#code').fill(code);
    await page.getByRole('button', { name: 'Enter code' }).click();
}
async function advance(page: Page, h: number) {
    await page.getByRole('button', { name: 'Time Machine' }).click();
    await page.locator('#wk-drawer-time').getByRole('button', { name: `+${h}h` }).click();
    await page.waitForLoadState('networkidle');
    await page.getByRole('button', { name: 'Time Machine' }).click();
}

for (const { w, h, scheme } of runs) {
    test(`${app}: judge walkthrough at ${w}px, ${scheme}`, async ({ page }) => {
        test.setTimeout(600_000);
        const log = walkLog(app, `${w}-${scheme}`);
        await page.emulateMedia({ colorScheme: scheme });
        await page.setViewportSize({ width: w, height: h });
        await signUp(page);
        await page.waitForLoadState('networkidle');
        log.step('Sign up as a judge (access code, name, password)', page.url());
        await fresh(page);
        const drawn = await page.evaluate(() => getComputedStyle(document.documentElement).colorScheme);
        log.step(`Open the console (system ${scheme})`, `drawn ${drawn}; tabs: ` + (await page.getByRole('tab').allInnerTexts()).join(', '), await log.shot(page, '01-console'));
        expect(drawn).toBe(scheme);
        const overflow = () => page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        const scrollY = () => page.evaluate(() => document.documentElement.scrollHeight - window.innerHeight);

        // The AI Buying Agent tab: the chat drafts the first order (the agent is the mock chat-completions server).
        await tab(page, 'AI Buying Agent');
        await page.getByLabel('What do you need?').fill('10 bags of layer feed under ₦190,000');
        await page.getByRole('button', { name: 'Ask the agent' }).click();
        await expect(page.getByText(/I drafted 10 bags of layer feed from Kano Feed Mill for ₦187,000/)).toBeVisible();
        log.step('AI Buying Agent tab: ask for 10 bags under ₦190,000', 'agent drafted Kano Feed Mill ₦187,000; state ' + await fresh(page));

        // The judge's own MCP client with the console token drafts the other orders (the chat has three requests an hour).
        await page.getByRole('button', { name: 'Connect your own AI' }).click();
        const drawer = page.locator('#wk-drawer-connect');
        await drawer.getByLabel('Name this connection').fill('Walkthrough client');
        await drawer.getByRole('button', { name: 'Generate token', exact: true }).click();
        await expect(drawer.locator('.wk-connect__secret')).toHaveText(/\d+\|\w{20,}/);
        const token = (await drawer.locator('.wk-connect__secret').innerText()).trim();
        const client = mcp(app, token);
        const init = await client.initialize();
        const tools = await client.listTools();
        expect(tools.status).toBe(200);
        const kano = (await client.call('search_catalog', { query: 'layer feed' })).data.items.find((i: any) => i.mill === 'Kano Feed Mill');
        const order = async () => (await client.call('draft_order', { lines: [{ catalog_item_id: kano.catalog_item_id, qty: 10 }], delivery_option: 'standard' })).data;
        const refused = await client.call('draft_order', { lines: [{ catalog_item_id: kano.catalog_item_id, qty: 10 }], delivery_option: 'standard', payout_account: '1' });
        const floatRefused = await client.call('search_catalog', { query: 'layer feed', max_price_naira: 1.5 });
        log.step('Connect your own AI: generate token; MCP initialize, tools/list, search_catalog', `HTTP ${init.status}/${tools.status}; tools: ${tools.json.result.tools.map((t: any) => t.name).join(', ')}; extra field refused: ${JSON.stringify(refused.json).includes('payout_account')}; JSON float refused: ${/text|float|string/i.test(JSON.stringify(floatRefused.json))}`, await log.shot(page, '02-connect'));
        await page.getByRole('button', { name: 'Connect your own AI' }).click();

        // Path 1: release.
        await fund(page); log.step('Farmer tab (F2): Approve this exact order', 'held; state ' + await fresh(page));
        await dispatch(page); log.step('Feed Mill tab (M1): photo, sealed, driver phone, Record dispatch', 'state ' + await fresh(page));
        await arrive(page); log.step('Haulage Truck Driver tab (J1): Log arrival', 'state ' + await fresh(page));
        const codes = await reveal(page);
        log.step('Farmer tab (F4): Show my codes; the note appears in the drawer bar', 'two 4-digit codes in the drawer-bar note', await log.shot(page, '03-codes-note'));
        await tab(page, 'Haulage Truck Driver');
        log.step('Switch to Haulage Truck Driver: the note stays', (await page.locator('#wk-codes-note').innerText()).replace(/\d{4}/g, '####').slice(0, 70));
        await enter(page, codes.release);
        await waitState(page, /completed_released/);
        log.step('Driver enters the Release code', 'state ' + await fresh(page), await log.shot(page, '04-released'));
        await expect(page.locator('#wk-codes-note')).toBeHidden();
        await expect(page.locator('#wk-ledger-tape')).toContainText('500,000');
        log.step('Reload: the codes note is gone; the ledger tape shows the release split', 'note hidden; tape lists the payout legs');

        // Path 2: reject, back at the depot, the mill collects.
        await order(); await fund(page); await dispatch(page); await arrive(page);
        const c2 = await reveal(page); await enter(page, c2.reject); await waitState(page, /rejected_in_return_transit/);
        log.step('Reject path: driver enters the Reject code', 'state ' + await fresh(page));
        await tab(page, 'Feed Mill Depot'); await page.getByRole('button', { name: /The load is back at/ }).click(); await waitState(page, /return_at_origin/);
        log.step('Feed Mill Depot tab (M2): the load is back', 'state ' + await fresh(page));
        await tab(page, 'Feed Mill'); await page.getByRole('button', { name: /I collected it/ }).click(); await waitState(page, /completed_returned_refunded/);
        log.step('Feed Mill tab: collected, the load is fine', 'state ' + await fresh(page), await log.shot(page, '05-return-done'));

        // Path 3: dispute and the arbiter.
        await order(); await fund(page); await dispatch(page); await arrive(page);
        await refreshTo(page, 'Farmer'); await page.getByRole('button', { name: /open a dispute/ }).click(); await waitState(page, /dispute/);
        log.step('Farmer tab: open a dispute', 'state ' + await fresh(page));
        await tab(page, 'Platform Arbiter');
        await page.locator('#r-buyer').fill('170000'); await page.locator('#r-seller').fill('12000'); await page.locator('#r-carrier').fill('0'); await page.locator('#r-platform').fill('0');
        await expect(page.locator('.ir-difference'), 'the arbiter\'s live difference line').toHaveText(/₦0\.00 left to allocate/, { timeout: 10_000 });
        log.step('Platform Arbiter tab (A1): ₦182,000 held (the driver was paid at arrival); 170,000 / 12,000 / 0 / 0', '₦0.00 left to allocate; submit enabled', await log.shot(page, '06-arbiter'));
        await page.getByRole('button', { name: 'Pay out this split' }).click(); await waitState(page, /resolved/);
        log.step('Arbiter pays out the split', 'state ' + await fresh(page));

        // Path 4: every deadline through the Time Machine.
        await order(); await fund(page);
        await advance(page, 24); await waitState(page, /expired|refund/);
        log.step('Time Machine +24h on a funded order (24h dispatch deadline)', 'state ' + await fresh(page));
        await order(); await fund(page); await dispatch(page);
        await advance(page, 72); await waitState(page, /dispute/);
        log.step('Time Machine +72h on a dispatched order (72h arrival deadline)', 'state ' + await fresh(page));
        await order(); await fund(page); await dispatch(page); await arrive(page);
        await advance(page, 48);
        const after48 = await fresh(page);
        log.step('Time Machine +48h on an arrived order (48h pickup deadline)', `state ${after48}; ${(await page.locator('#wk-deal-state').innerText()).match(/Deadline[^\n]*/)?.[0] ?? ''}`);
        await advance(page, 24); await waitState(page, /auto/);
        log.step('Time Machine +24h more: the pickup deadline passes', 'state ' + await fresh(page), await log.shot(page, '07-auto-release'));
        await order(); await fund(page); await dispatch(page); await arrive(page);
        const c4 = await reveal(page); await enter(page, c4.reject); await waitState(page, /rejected_in_return_transit/);
        await advance(page, 72); await waitState(page, /not_returned|completed/);
        log.step('Time Machine +72h on a rejected order in return transit', 'state ' + await fresh(page));
        await order(); await fund(page); await dispatch(page); await arrive(page);
        const c5 = await reveal(page); await enter(page, c5.reject); await waitState(page, /rejected_in_return_transit/);
        await tab(page, 'Feed Mill Depot'); await page.getByRole('button', { name: /The load is back at/ }).click(); await waitState(page, /return_at_origin/);
        await advance(page, 48); await waitState(page, /completed/);
        log.step('Time Machine +48h on an order back at the depot', 'state ' + await fresh(page));

        // Drawers, Break It, the hostile agent.
        for (const d of ['SMS inbox', 'Time Machine', 'Connect your own AI', /^AI activity/, 'Break It'] as const) {
            await page.locator('#wk-drawer-bar').getByRole('button', { name: d }).click();
            await page.waitForTimeout(200);
            log.step(`Open drawer ${d}`, `no horizontal scroll: ${(await overflow()) <= 0}; page scroll ${await scrollY()}px`);
            await page.locator('#wk-drawer-bar').getByRole('button', { name: d }).click();
        }
        if (w === 1366) expect(await scrollY()).toBeLessThanOrEqual(0);
        await page.getByRole('button', { name: 'Break It' }).click();
        for (const [s, title] of [['Duplicate webhook', 'Duplicate webhook'], ['Double release', 'Double release'], ['Price changed', 'Price changed after approval'], ['Account swapped', 'Payout account swapped after approval']]) {
            await page.locator('#wk-drawer-breakit').getByRole('button', { name: s, exact: true }).click();
            const r = page.getByRole('region', { name: `${title} result` });
            await expect(r).toBeVisible({ timeout: 25_000 });
            log.step(`Break It: ${s}`, (await r.innerText()).slice(0, 160));
        }
        await page.locator('#wk-drawer-breakit').getByRole('button', { name: 'Hostile agent', exact: true }).click();
        const hostile = page.getByRole('region', { name: 'Hostile agent result' });
        await expect(hostile.getByText('The token was revoked afterwards (0 left)')).toBeVisible({ timeout: 40_000 });
        log.step('Break It: Hostile agent (H1 to H6, real MCP calls)', 'H5: ' + (await hostile.getByRole('article', { name: 'H5' }).innerText()).slice(0, 100), await log.shot(page, '08-hostile'));
        await page.getByRole('button', { name: 'Break It' }).click();
        await page.getByRole('button', { name: /^AI activity/ }).click();
        await expect(page.locator('#wk-drawer-activity')).toContainText('Walkthrough client', { timeout: 15_000 });
        log.step('AI activity feed lists the client\'s calls and the hostile agent\'s', (await page.locator('#wk-drawer-activity').innerText()).slice(0, 120), await log.shot(page, '09-activity'));
        await page.getByRole('button', { name: /^AI activity/ }).click();

        // A last MCP draft, approved by a person in the UI, carries the label line on F2.
        const last = await order();
        await page.goto(last.approval_link);
        await expect(page.getByText('Drafted by your connected AI (Walkthrough client)')).toBeVisible();
        await page.getByRole('button', { name: 'Approve this exact order' }).click();
        await expect(page.getByRole('heading', { name: /is held/ })).toBeVisible();
        log.step('Open the AI draft (F2 shows "Drafted by your connected AI (Walkthrough client)") and approve it as a person', 'held', await log.shot(page, '10-mcp-draft-held'));
        expect(await overflow()).toBeLessThanOrEqual(0);
    });
}

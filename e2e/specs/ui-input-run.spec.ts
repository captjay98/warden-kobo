import { expect, test } from '@playwright/test';
import { artisan, mcp, signUp, tokenFor } from '../support/app';
import { checkBoth, type Finding } from '../support/ui';
import { desktopPass } from '../support/ui-input-run';

// 11A.3 to 11A.7 (R19.1, R19.10, R19.11): every InputRun role screen at 390px and 360px: screenshot, axe AA, no
// horizontal scroll, 44px targets. Findings are collected and reported together; the test fails if there are any.

const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');
const app = 'input-run';

async function chat(page: any, text: string) {
    await page.goto('/chat');
    await page.getByLabel('What do you need?').fill(text);
    await page.getByRole('button', { name: 'Ask the agent' }).click();
}

async function openLatestOrder(page: any): Promise<{ link: string; ref: string }> {
    const open = page.getByRole('link', { name: 'Open the order' }).last();
    await expect(open).toBeVisible();
    const link = (await open.getAttribute('href')) as string;
    await page.goto(link);
    await expect(page.getByRole('button', { name: 'Approve this exact order' })).toBeVisible();
    return { link, ref: '' };
}

async function approve(page: any, link: string) {
    await page.goto(link);
    await page.getByRole('button', { name: 'Approve this exact order' }).click();
    await expect(page.getByRole('heading', { name: 'Your ₦187,000 is held' })).toBeVisible();
}

async function refOf(page: any, judge: string, link: string): Promise<string> {
    // The order list over MCP gives each order's ref, newest first; the link's token identifies which.
    const ai = mcp(app, tokenFor(app, judge));
    const orders = (await ai.call('list_my_orders', {})).data.orders;
    return orders[0].order_ref as string;
}

async function dispatch(page: any, ref: string) {
    await page.goto(`/orders/${ref}/dispatch`);
    const up = page.waitForResponse((r: any) => r.url().includes('upload-file') && r.ok());
    await page.setInputFiles('#photo', { name: 'ticket.png', mimeType: 'image/png', buffer: png });
    await up;
    await page.getByLabel(/sealed/i).check();
    await page.getByLabel(/phone/i).fill('08012345678');
}

async function reveal(page: any, ref: string) {
    await page.goto(`/orders/${ref}/gate`);
    await page.getByRole('button', { name: 'Show my codes' }).click();
    const rel = page.locator('.wk-code-card--release .wk-code-card__cell');
    await expect(rel).toHaveText(/^\d{4}$/);
    return { release: (await rel.innerText()).trim(), reject: (await page.locator('.wk-code-card--reject .wk-code-card__cell').innerText()).trim() };
}

async function enterCode(page: any, ref: string, code: string) {
    await page.goto(`/orders/${ref}/code`);
    await page.locator('#code').fill(code);
    await page.getByRole('button', { name: 'Enter code' }).click();
}

async function toArrived(page: any, ref: string) {
    await dispatch(page, ref);
    await page.getByRole('button', { name: 'Record dispatch' }).click();
    await expect(page.getByText('The load is on its way')).toBeVisible();
    await page.goto(`/orders/${ref}/job`);
    await page.getByRole('button', { name: /Log arrival/ }).click();
    await expect(page.getByText('Arrival logged')).toBeVisible();
}

test('every InputRun role screen passes the UI checks at 390px and 360px', async ({ page }) => {
    test.setTimeout(180_000);
    const findings: Finding[] = [];
    const judge = await signUp(page);
    await page.waitForLoadState('networkidle');

    // F1: the chat, empty then with the agent's answer.
    await page.goto('/chat');
    await checkBoth(page, app, 'F1-chat-empty', findings);
    await chat(page, '10 bags of layer feed under ₦190,000');
    await expect(page.getByText('Searched the Sample Feed Mill Catalog')).toBeVisible();
    await expect(page.getByText(/I drafted 10 bags of layer feed from Kano Feed Mill for ₦187,000/)).toBeVisible();
    await checkBoth(page, app, 'F1-chat-with-order', findings);
    await desktopPass(page, app, 'F1-chat-with-order', findings);
    const order1 = await openLatestOrder(page);

    // F2: the order card, then held.
    await checkBoth(page, app, 'F2-order-approve', findings);
    await desktopPass(page, app, 'F2-order-approve', findings);
    await page.getByRole('button', { name: 'Approve this exact order' }).click();
    await expect(page.getByRole('heading', { name: 'Your ₦187,000 is held' })).toBeVisible();
    await checkBoth(page, app, 'F2-order-held', findings);
    const ref1 = await refOf(page, judge, order1.link);
    await page.goto(`/orders/${ref1}`);
    await checkBoth(page, app, 'F3-tracking', findings);
    await desktopPass(page, app, 'F3-tracking', findings);

    // M1 mill dispatch, H1 job card and arrival.
    await dispatch(page, ref1);
    await checkBoth(page, app, 'M1-mill-dispatch', findings);
    await desktopPass(page, app, 'M1-mill-dispatch', findings);
    await page.getByRole('button', { name: 'Record dispatch' }).click();
    await expect(page.getByText('The load is on its way')).toBeVisible();
    await page.goto(`/orders/${ref1}/job`);
    await checkBoth(page, app, 'H1-job-card', findings);
    await desktopPass(page, app, 'H1-job-card', findings);
    await page.getByRole('button', { name: /Log arrival/ }).click();
    await expect(page.getByText('Arrival logged')).toBeVisible();
    await checkBoth(page, app, 'H1-arrival-logged', findings);

    // F4: count the bags, codes shown once, after a reload, then the driver's keypad.
    await page.goto(`/orders/${ref1}/gate`);
    await checkBoth(page, app, 'F4-count-the-bags', findings);
    await desktopPass(page, app, 'F4-count-the-bags', findings);
    const codes = await reveal(page, ref1);
    await checkBoth(page, app, 'F4-codes-shown', findings);
    await page.reload();
    await expect(page.getByRole('button', { name: 'Get new codes' })).toBeVisible();
    await expect(page.locator('.wk-code-card--release .wk-code-card__cell')).toHaveText('····');
    await checkBoth(page, app, 'F4-after-reload', findings);
    await page.goto(`/orders/${ref1}/code`);
    await checkBoth(page, app, 'H1-code-keypad', findings);
    await enterCode(page, ref1, codes.release);
    await expect(page.getByText('Released')).toBeVisible();
    await page.goto(`/orders/${ref1}`);
    await checkBoth(page, app, 'F3-outcome-released', findings);
    await desktopPass(page, app, 'F3-outcome-released', findings);

    // F5: payment blocked after the mill's account is swapped.
    await chat(page, 'another 10 bags');
    await expect(page.getByRole('link', { name: 'Open the order' }).nth(1)).toBeVisible();
    const order2 = await openLatestOrder(page);
    await approve(page, order2.link);
    const ref2 = await refOf(page, judge, order2.link);
    await toArrived(page, ref2);
    const workspace = artisan(app, 'tinker', '--execute=echo \\DB::table("users")->where("name", "' + judge + '")->value("workspace_id");');
    artisan(app, 'wk:swap-payout', workspace);
    const codes2 = await reveal(page, ref2);
    await enterCode(page, ref2, codes2.release);
    await expect(page.getByText('Nothing was paid out')).toBeVisible();
    await page.goto(`/orders/${ref2}`);
    await expect(page.getByRole('heading', { name: 'We stopped this payment' })).toBeVisible();
    await checkBoth(page, app, 'F5-payment-blocked', findings);

    // A1: the arbiter's panel for that disputed order.
    await page.goto(`/orders/${ref2}/resolve`);
    await checkBoth(page, app, 'A1-arbiter', findings);

    // Reject path: M2 depot return and the mill's collection.
    await chat(page, 'one more order');
    await expect(page.getByRole('link', { name: 'Open the order' }).nth(2)).toBeVisible();
    const order3 = await openLatestOrder(page);
    await approve(page, order3.link);
    const ref3 = await refOf(page, judge, order3.link);
    await toArrived(page, ref3);
    const codes3 = await reveal(page, ref3);
    await enterCode(page, ref3, codes3.reject);
    await expect(page.getByText('Rejected')).toBeVisible();
    await page.goto(`/orders/${ref3}/return`);
    await checkBoth(page, app, 'M2-depot-return', findings);
    await page.getByRole('button', { name: /The load is back at/ }).click();
    await expect(page.getByText('Back at the depot')).toBeVisible();
    await page.goto(`/orders/${ref3}/collect`);
    await checkBoth(page, app, 'M2-mill-collects-or-contests', findings);
    await page.getByRole('button', { name: /I collected it/ }).click();
    await expect(page.getByText('The refund and the return fee have been paid')).toBeVisible(); // not 'Collected', which also matches the button
    await page.goto(`/orders/${ref3}`);
    await checkBoth(page, app, 'F3-outcome-refunded', findings);

    // F6: the agent is off when the hourly limit is reached (three requests an hour in this run).
    await chat(page, 'a fourth request');
    await expect(page.getByText(/hourly limit/)).toBeVisible();
    await checkBoth(page, app, 'F6-agent-limit-reached', findings);

    const report = findings.map((f) => `${f.screen} @${f.width} [${f.kind}] ${f.detail}`).join('\n');
    console.log(report || 'no findings');
    expect(findings.length, report).toBe(0);
});

test('S1 judge access in the farm look at 390px and 360px, and judge sign-in, sign-in and About at 1440 (light and dark)', async ({ page }) => {
    const findings: Finding[] = [];
    await page.goto('/judge/signup');
    await checkBoth(page, app, 'S1-judge-access', findings);
    await desktopPass(page, app, 'S1-judge-access', findings);
    for (const scheme of ['light', 'dark'] as const) {
        await page.emulateMedia({ colorScheme: scheme });
        const tag = scheme === 'dark' ? '-dark' : '';
        for (const [screen, path] of [['S1-judge-access', '/judge/signup'], ['S1-judge-sign-in', '/judge/login'], ['S3-sign-in', '/sign-in'], ['A0-about', '/about']] as const) {
            await page.goto(path);
            await desktopPass(page, app, `${screen}${tag}`, findings);
        }
    }
    const report = findings.map((f) => `${f.screen} @${f.width} [${f.kind}] ${f.detail}`).join('\n');
    console.log(report || 'no findings');
    expect(findings.length, report).toBe(0);
});

test('F2 for a draft made over MCP, the screenshot for the owner (R19.1)', async ({ page }) => {
    const findings: Finding[] = [];
    const judge = await signUp(page);
    await page.waitForLoadState('networkidle');
    const ai = mcp(app, tokenFor(app, judge));
    const kano = (await ai.call('search_catalog', { query: 'layer feed' })).data.items.find((i: any) => i.mill === 'Kano Feed Mill');
    const draft = (await ai.call('draft_order', { lines: [{ catalog_item_id: kano.catalog_item_id, qty: 10 }], delivery_option: 'standard' })).data;
    await page.goto(draft.approval_link);
    await expect(page.getByText('Drafted by your connected AI (Playwright AI)')).toBeVisible();
    await checkBoth(page, app, 'F2-order-approve-mcp-draft', findings);
    const report = findings.map((f) => `${f.screen} @${f.width} [${f.kind}] ${f.detail}`).join('\n');
    console.log(report || 'no findings');
    expect(findings.length, report).toBe(0);
});

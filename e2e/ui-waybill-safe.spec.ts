import { expect, test } from '@playwright/test';
import { artisan, mcp, signUp, tokenFor } from './support/app';
import { checkBoth, type Finding } from './support/ui';

// 10A.3 to 10A.7 (R19.1, R19.10, R19.11): every WaybillSafe role screen at 390px and 360px: screenshot, axe AA,
// no horizontal scroll, 44px targets. Findings are collected and reported together; the test fails if there are any.

const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');
const app = 'waybill-safe';

async function newDeal(page: any, via: 'form' | 'mcp', judge: string) {
    if (via === 'mcp') {
        const ai = mcp(app, tokenFor(app, judge));
        const d = (await ai.call('draft_deal_link', { item: 'HP EliteBook 840 G8, 16GB / 512GB', price_naira: '150000', carrier_fee_naira: '5000', origin_park: 'jibowu', destination_park: 'kawo' })).data;
        return { ref: d.deal_ref as string, link: d.link as string };
    }
    await page.goto('/deals/new');
    await page.getByLabel('What are you selling?').fill('HP EliteBook 840 G8, 16GB / 512GB');
    await page.getByLabel('Price (₦)').fill('150000');
    await page.getByLabel(/fee \(₦\)/).fill('5000');
    await page.getByRole('button', { name: 'Create deal link' }).click();
    await expect(page.getByRole('heading', { name: 'Share the deal link' })).toBeVisible();
    const link = (await page.locator('.wb-link').innerText()).trim();
    const ref = (await page.getByText(/^Deal /).locator('.wk-mono').innerText()).replace('WS-', '');
    return { ref, link };
}

async function fund(page: any, link: string) {
    await page.goto(link);
    await page.getByRole('button', { name: 'Pay ₦155,000 into hold' }).click();
    await expect(page.getByRole('heading', { name: 'Your ₦155,000 is held' })).toBeVisible();
}

async function dispatch(page: any, ref: string) {
    await page.goto(`/deals/${ref}/dispatch`);
    const up = page.waitForResponse((r: any) => r.url().includes('upload-file') && r.ok());
    await page.setInputFiles('#photo', { name: 'waybill.png', mimeType: 'image/png', buffer: png });
    await up;
    await page.getByLabel('The parcel is sealed').check();
    await page.getByLabel(/phone/i).fill('08012345678');
}

async function reveal(page: any, ref: string) {
    await page.goto(`/deals/${ref}/parcel`);
    await page.getByRole('button', { name: 'Show my codes' }).click();
    const rel = page.locator('.wk-code-card--release .wk-code-card__cell');
    await expect(rel).toHaveText(/^\d{4}$/);
    return { release: (await rel.innerText()).trim(), reject: (await page.locator('.wk-code-card--reject .wk-code-card__cell').innerText()).trim() };
}

async function enterCode(page: any, ref: string, code: string) {
    await page.goto(`/deals/${ref}/code`);
    await page.locator('#code').fill(code);
    await page.getByRole('button', { name: 'Enter code' }).click();
}

test('every WaybillSafe role screen passes the UI checks at 390px and 360px', async ({ page }) => {
    const findings: Finding[] = [];
    const judge = await signUp(page, undefined);
    await page.waitForLoadState('networkidle');

    // S1 is the sign-up page; it is seen before signing in, so capture it in a fresh context below.

    // V1, V2
    await page.goto('/deals/new');
    await page.getByLabel('What are you selling?').fill('HP EliteBook 840 G8, 16GB / 512GB');
    await page.getByLabel('Price (₦)').fill('150000');
    await page.getByLabel(/fee \(₦\)/).fill('5000');
    await expect(page.getByText('Where the money goes')).toBeVisible();
    await checkBoth(page, app, 'V1-create-deal', findings);
    await page.getByRole('button', { name: 'Create deal link' }).click();
    await expect(page.getByRole('heading', { name: 'Share the deal link' })).toBeVisible();
    await checkBoth(page, app, 'V2-share-link', findings);
    const link = (await page.locator('.wb-link').innerText()).trim();
    const ref = (await page.getByText(/^Deal /).locator('.wk-mono').innerText()).replace('WS-', '');

    // B1, then B2 (held)
    await page.goto(link);
    await checkBoth(page, app, 'B1-approve', findings);
    await page.getByRole('button', { name: 'Pay ₦155,000 into hold' }).click();
    await expect(page.getByRole('heading', { name: 'Your ₦155,000 is held' })).toBeVisible();
    await checkBoth(page, app, 'B1-held', findings);
    await page.goto(`/deals/${ref}`);
    await checkBoth(page, app, 'B2-tracking', findings);

    // V4 dispatch, D1 arrival
    await dispatch(page, ref);
    await checkBoth(page, app, 'V4-dispatch-proof', findings);
    await page.getByRole('button', { name: 'Record dispatch' }).click();
    await expect(page.getByText('The parcel is on its way')).toBeVisible();
    await page.goto(`/deals/${ref}/arrival`);
    await checkBoth(page, app, 'D1-job-card', findings);
    await page.getByRole('button', { name: /Log arrival/ }).click();
    await expect(page.getByText('Arrival logged')).toBeVisible();
    await checkBoth(page, app, 'D2-arrival-logged', findings);

    // B3 codes, D3 keypad
    await page.goto(`/deals/${ref}/parcel`);
    await checkBoth(page, app, 'B3-open-the-carton', findings);
    const codes = await reveal(page, ref);
    await checkBoth(page, app, 'B3-codes-shown', findings);
    await page.reload();
    await expect(page.getByRole('button', { name: 'Get new codes' })).toBeVisible();
    await expect(page.locator('.wk-code-card--release .wk-code-card__cell')).toHaveText('····');
    await checkBoth(page, app, 'B3-after-reload', findings);
    await page.goto(`/deals/${ref}/code`);
    await checkBoth(page, app, 'D3-keypad', findings);

    // B4 dispute
    await page.goto(`/deals/${ref}/parcel`);
    await page.getByRole('button', { name: /open a dispute/ }).click();
    await expect(page.getByText('Dispute open')).toBeVisible();
    await checkBoth(page, app, 'B4-dispute', findings);

    // R1 resolver
    await page.goto(`/deals/${ref}/resolve`);
    await checkBoth(page, app, 'R1-resolver', findings);

    // Second deal: release path outcome (B5), driver paid.
    const d2 = await newDeal(page, 'mcp', judge);
    await page.goto(d2.link);
    await expect(page.getByText('Drafted by your connected AI (Playwright AI)')).toBeVisible();
    await checkBoth(page, app, 'B1-approve-mcp-draft', findings);
    await fund(page, d2.link);
    await dispatch(page, d2.ref);
    await page.getByRole('button', { name: 'Record dispatch' }).click();
    await expect(page.getByText('The parcel is on its way')).toBeVisible();
    await page.goto(`/deals/${d2.ref}/arrival`);
    await page.getByRole('button', { name: /Log arrival/ }).click();
    await expect(page.getByText('Arrival logged')).toBeVisible();
    const c2 = await reveal(page, d2.ref);
    await enterCode(page, d2.ref, c2.release);
    await expect(page.getByText('Released')).toBeVisible();
    await checkBoth(page, app, 'D4-code-accepted', findings);
    await page.goto(`/deals/${d2.ref}`);
    await checkBoth(page, app, 'B5-outcome-released', findings);

    // Third deal: reject, return to origin (O1), seller collection (V5).
    const d3 = await newDeal(page, 'form', judge);
    await fund(page, d3.link);
    await dispatch(page, d3.ref);
    await page.getByRole('button', { name: 'Record dispatch' }).click();
    await expect(page.getByText('The parcel is on its way')).toBeVisible();
    await page.goto(`/deals/${d3.ref}/arrival`);
    await page.getByRole('button', { name: /Log arrival/ }).click();
    await expect(page.getByText('Arrival logged')).toBeVisible();
    const c3 = await reveal(page, d3.ref);
    await enterCode(page, d3.ref, c3.reject);
    await expect(page.getByText('Rejected')).toBeVisible();
    await page.goto(`/deals/${d3.ref}/return`);
    await checkBoth(page, app, 'O1-return-at-origin', findings);
    await page.getByRole('button', { name: /The parcel is back at/ }).click();
    await expect(page.getByText('Back at the park')).toBeVisible();
    await page.goto(`/deals/${d3.ref}/collect`);
    await checkBoth(page, app, 'V5-collect-or-contest', findings);
    await page.getByRole('button', { name: /I collected it/ }).click();
    await expect(page.getByText('The refund and the return fee have been paid')).toBeVisible(); // not 'Collected', which also matches the button
    await page.goto(`/deals/${d3.ref}`);
    await checkBoth(page, app, 'B5-outcome-refunded', findings);

    const report = findings.map((f) => `${f.screen} @${f.width} [${f.kind}] ${f.detail}`).join('\n');
    console.log(report || 'no findings');
    expect(findings.length, report).toBe(0);
});

test('S1 judge access in the waybill look at 390px and 360px', async ({ page }) => {
    const findings: Finding[] = [];
    await page.goto('/judge/signup');
    await checkBoth(page, app, 'S1-judge-access', findings);
    const report = findings.map((f) => `${f.screen} @${f.width} [${f.kind}] ${f.detail}`).join('\n');
    console.log(report || 'no findings');
    expect(findings.length, report).toBe(0);
});

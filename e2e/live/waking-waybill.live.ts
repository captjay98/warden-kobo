import { expect, test } from '@playwright/test';
import { connectToken, judgeSession, startOver, mcp } from './support';

// Runs only against waybill-safe (WK_LIVE_APP); the other app has no such screens.
test.skip((process.env.WK_LIVE_APP ?? 'waybill-safe') !== 'waybill-safe', 'runs only with WK_LIVE_APP=waybill-safe');

// R18.5 on WaybillSafe: the buyer's "Pay into hold" (approve) after Aurora has paused shows the waking-up line, then the deal is held.
test('after Aurora pauses, approving shows the waking-up line and then holds the money', async ({ page }) => {
    test.setTimeout(900_000);
    await judgeSession(page);
    expect(await startOver(page), 'the judge console opens').toBe(200);
    const ai = mcp('/mcp/waybill-safe', await connectToken(page));
    await ai.initialize();
    const draft = (await ai.call('draft_deal_link', { item: 'Waking check', price_naira: '150000', carrier_fee_naira: '5000', origin_park: 'jibowu', destination_park: 'kawo' })).data;
    await page.goto(draft.link);
    await expect(page.getByRole('button', { name: 'Pay ₦155,000 into hold' })).toBeVisible();
    await page.waitForTimeout(Number(process.env.WK_LIVE_IDLE_MS ?? 540_000));
    const started = Date.now();
    await page.getByRole('button', { name: 'Pay ₦155,000 into hold' }).click();
    const waking = page.getByText(/Waking up the database/);
    await expect(waking.first()).toBeVisible({ timeout: 40_000 });
    console.log(`LIVE waking-line-visible-after-ms: ${Date.now() - started}`);
    await expect(page.getByRole('heading', { name: 'Your ₦155,000 is held' })).toBeVisible({ timeout: 60_000 });
    console.log(`LIVE held-after-ms: ${Date.now() - started}`);
});

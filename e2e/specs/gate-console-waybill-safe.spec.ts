import { expect, test } from '@playwright/test';
import { mcp, signUp, tokenFor } from '../support/app';
import { consoleGate } from '../support/console-gate';

// Gate 12A.4 for waybill-safe: axe on every role tab and every drawer, keyboard pass, layout at 1366x768 and 360px.
const app = 'waybill-safe';

test('console gate: axe, keyboard and layout with a funded deal', async ({ page }) => {
    const judge = await signUp(page);
    await page.waitForLoadState('networkidle');
    const ai = mcp(app, tokenFor(app, judge));
    const d = app === 'waybill-safe'
        ? (await ai.call('draft_deal_link', { item: 'HP EliteBook 840 G8', price_naira: '150000', carrier_fee_naira: '5000', origin_park: 'jibowu', destination_park: 'kawo' })).data
        : null;
    if (d) {
        await page.goto(d.link);
        await page.getByRole('button', { name: /into hold/ }).click();
        await expect(page.getByRole('heading', { name: /is held/ })).toBeVisible();
    }
    const findings = await consoleGate(page, app);
    const report = findings.map((f) => `${f.screen} @${f.width} [${f.kind}] ${f.detail}`).join('\n');
    console.log(report || 'no findings');
    expect(findings.length, report).toBe(0);
});

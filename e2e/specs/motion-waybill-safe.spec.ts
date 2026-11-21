import { expect, test } from '@playwright/test';
import { mcp, signUp, tokenFor } from '../support/app';
import { exerciseCodes, reducedMotionChecks, stubHaptics } from '../support/motion';

// Motion and haptics (owner, 21 Nov): the keypad pops and taps (10 ms), a wrong code shakes the code box once and keeps its text
// error (30, 40, 30 ms), success gives 20 ms, nothing vibrates on load, and reduced motion leaves everything resting and visible.
const app = 'waybill-safe';
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');

test('keypad, wrong code and success: classes and vibration patterns', async ({ page }) => {
    await stubHaptics(page);
    const judge = await signUp(page);
    await page.waitForLoadState('networkidle');
    const ai = mcp(app, tokenFor(app, judge));
    const d = (await ai.call('draft_deal_link', { item: 'HP EliteBook', price_naira: '150000', carrier_fee_naira: '5000', origin_park: 'jibowu', destination_park: 'kawo' })).data;
    await page.goto(d.link);
    await page.getByRole('button', { name: /into hold/ }).click();
    await expect(page.getByRole('heading', { name: /is held/ })).toBeVisible();
    await page.goto(`/deals/${d.deal_ref}/dispatch`);
    const up = page.waitForResponse((r) => r.url().includes('upload-file') && r.ok());
    await page.setInputFiles('#photo', { name: 'w.png', mimeType: 'image/png', buffer: png });
    await up;
    await page.getByLabel(/sealed/i).check();
    await page.getByLabel(/phone/i).fill('08012345678');
    await page.getByRole('button', { name: 'Record dispatch' }).click();
    await expect(page.getByText('on its way')).toBeVisible();
    await page.goto(`/deals/${d.deal_ref}/arrival`);
    await page.getByRole('button', { name: /Log arrival/ }).click();
    await expect(page.getByText('Arrival logged')).toBeVisible();

    await exerciseCodes(page, 'Buyer', 'Motor Park Driver');
});

test('reduced motion: nothing animates or stays hidden, and nothing vibrates', async ({ page }) => {
    await stubHaptics(page);
    for (const path of ['/', '/about']) await reducedMotionChecks(page, path);
});

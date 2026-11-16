import { expect, test } from '@playwright/test';
import { mcp, signUp, tokenFor } from './support/app';

// 12A.2 (R19.5, R7.4): reveal the codes as Buyer, switch to Driver, read the note, enter a code, reload and confirm the
// note is gone; the note text is absent from every role view and from a second judge's session.
const app = 'waybill-safe';
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');

test('the buyer\'s codes note lives in the drawer bar, in memory only', async ({ page, browser }) => {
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

    await page.setViewportSize({ width: 1366, height: 768 });
    await page.goto('/console');
    const note = page.locator('#wk-codes-note');
    await expect(note).toBeHidden();

    // Reveal as Buyer: the note shows the same codes, in the drawer bar and not in any role view.
    await page.getByRole('tab', { name: 'Buyer' }).click();
    await page.getByRole('button', { name: 'Show my codes' }).click();
    await expect(note).toBeVisible();
    const release = (await note.locator('b').first().innerText()).trim();
    expect(release).toMatch(/^\d{4}$/);
    expect(await page.locator('#wk-role-view').innerText()).not.toContain('Buyer\'s codes, shown in this browser tab only');

    // Switch to Driver: the note is still there; enter the code; the deal leaves "arrived" and the note clears.
    await page.getByRole('tab', { name: 'Motor Park Driver' }).click();
    await expect(note).toBeVisible();
    await page.locator('#code').fill(release);
    await page.getByRole('button', { name: 'Enter code' }).click();
    await expect(note).toBeHidden({ timeout: 10_000 });

    // A reload clears the store, and a second judge never has it.
    await page.reload();
    await expect(page.locator('#wk-codes-note')).toBeHidden();
    const other = await browser.newPage({ baseURL: page.url().split('/console')[0] });
    await signUp(other);
    await other.goto('/console');
    expect(await other.content()).not.toContain(release + '</b>');
    await other.close();
});

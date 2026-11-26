import { expect, test } from '@playwright/test';
import { signUp } from '../support/app';

// Video rehearsal defects (19 Nov 2026): (a) the console Deal state card never cuts its last transition;
// (c) "Record dispatch" cannot be submitted while the photo is still uploading.
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');

for (const [w, h] of [[1440, 900], [1024, 768], [390, 844], [360, 800]] as const) {
    test(`Deal state card shows every transition, the last one whole, at ${w}x${h}`, async ({ page }) => {
        await signUp(page);
        await page.setViewportSize({ width: w, height: h });
        await page.goto('/deals/new');
        await page.locator('#item').fill('HP EliteBook 840 G8');
        await page.locator('#price').fill('150000');
        await page.locator('#fee').fill('5000');
        await page.getByRole('button', { name: 'Create deal link' }).click();
        await page.waitForLoadState('networkidle');
        const ref = (await page.getByText(/^Deal /).locator('.wk-mono').innerText()).replace('WS-', '');
        await page.goto((await page.locator('.wb-link').innerText()).trim());
        await page.getByRole('button', { name: /into hold/ }).click();
        await expect(page.getByRole('heading', { name: /is held/ })).toBeVisible();
        await page.goto(`/deals/${ref}/dispatch`);
        const up = page.waitForResponse((r) => r.url().includes('upload-file') && r.ok());
        await page.setInputFiles('#photo', { name: 'w.png', mimeType: 'image/png', buffer: png });
        await up;
        await page.getByLabel('The parcel is sealed').check();
        await page.getByLabel(/phone/i).fill('08012345678');
        await page.getByRole('button', { name: 'Record dispatch' }).click();
        await expect(page.getByText('on its way')).toBeVisible();
        await page.goto('/console');
        await page.getByRole('tab', { name: 'Motor Park Driver', exact: true }).click();
        await page.getByRole('button', { name: /Log arrival/ }).click();
        await expect(page.getByText('Arrival logged').first()).toBeVisible();
        await page.goto('/console');
        await page.getByRole('tab', { name: 'Buyer', exact: true }).click();
        await page.getByRole('button', { name: 'Show my codes' }).click();
        await expect(page.locator('#wk-codes-note')).toBeVisible();
        const release = (await page.locator('#wk-codes-note b').nth(0).innerText()).trim();
        await page.getByRole('tab', { name: 'Motor Park Driver', exact: true }).click();
        await page.waitForLoadState('networkidle');
        await page.locator('#code').fill(release);
        await page.getByRole('button', { name: 'Enter code' }).click();
        await expect(page.locator('#wk-deal-state')).toContainText('completed_released', { timeout: 20_000 });
        await page.goto('/console');
        await expect(page.locator('#wk-deal-state')).toContainText('completed_released');
        const r = await page.evaluate(() => {
            const card = document.getElementById('wk-deal-state')!;
            const list = card.querySelector('.wk-deal-timeline') as HTMLElement;
            const items = [...list.querySelectorAll('li')];
            const last = items[items.length - 1];
            const lb = last.getBoundingClientRect(); const cb = card.getBoundingClientRect(); const ob = list.getBoundingClientRect();
            return { n: items.length, text: last.textContent ?? '', hidden: list.scrollHeight - list.clientHeight, inList: lb.bottom <= ob.bottom + 1, inCard: lb.bottom <= cb.bottom + 1 };
        });
        expect(r.n).toBeGreaterThanOrEqual(3);
        expect(r.text).toContain('completed_released');
        expect(r.hidden, 'the timeline scrolls: its last transition is cut off').toBeLessThanOrEqual(1);
        expect(r.inList && r.inCard, 'last transition sits outside its card').toBe(true);
    });
}

test('Record dispatch waits for the photo upload and never shows "photo is required" after choosing a file', async ({ page }) => {
    await signUp(page);
    await page.goto('/deals/new');
    await page.locator('#item').fill('HP EliteBook 840 G8');
    await page.locator('#price').fill('150000');
    await page.locator('#fee').fill('5000');
    await page.getByRole('button', { name: 'Create deal link' }).click();
    await page.waitForLoadState('networkidle');
    const ref = (await page.getByText(/^Deal /).locator('.wk-mono').innerText()).replace('WS-', '');
    await page.goto((await page.locator('.wb-link').innerText()).trim());
    await page.getByRole('button', { name: /into hold/ }).click();
    await expect(page.getByRole('heading', { name: /is held/ })).toBeVisible();
    await page.goto(`/deals/${ref}/dispatch`);
    await page.getByLabel('The parcel is sealed').check();
    await page.getByLabel(/phone/i).fill('08012345678');
    // Hold the upload for 2.5 s so the window is wide and the test is not about luck.
    await page.route('**/upload-file**', async (route) => { await new Promise((r) => setTimeout(r, 2500)); await route.continue(); });
    const up = page.waitForResponse((r) => r.url().includes('upload-file') && r.ok(), { timeout: 15_000 });
    await page.setInputFiles('#photo', { name: 'waybill.png', mimeType: 'image/png', buffer: png });
    const submit = page.getByRole('button', { name: /Record dispatch|Uploading/ });
    await expect(submit).toBeDisabled();
    await expect(page.getByText('Uploading the photo', { exact: false }).first()).toBeVisible();
    await up;
    await expect(page.getByRole('button', { name: 'Record dispatch' })).toBeEnabled({ timeout: 10_000 });
    await page.getByRole('button', { name: 'Record dispatch' }).click();
    await expect(page.getByText('on its way')).toBeVisible();
    await expect(page.getByText('The photo field is required')).toHaveCount(0);
});

import { expect, test } from '@playwright/test';
import { signUp } from '../support/app';
import { shotsDir } from '../support/ui';

// UI QA D2/D3 (19 Nov 2026): at 390 and 360 the heist drawer paints its fee-at-the-door button, and the ledger tape shows every column.
for (const width of [390, 360]) {
    test(`waybill-safe: heist drawer and ledger tape at ${width}px (viewport shots)`, async ({ page }) => {
        await signUp(page);
        await page.setViewportSize({ width, height: 800 });
        await page.goto('/console');
        await page.getByRole('button', { name: 'Break It' }).click();
        await expect(page.getByText(/Stolen: ₦0 of/)).toBeVisible({ timeout: 30_000 });
        await page.getByRole('button', { name: 'More attacks' }).click();
        await page.getByRole('textbox', { name: 'Kobo to add' }).fill('250000');
        const fee = page.getByRole('button', { name: 'Add a fee at the door' });
        await fee.scrollIntoViewIfNeeded();
        await expect(fee).toBeVisible();
        const box = await fee.boundingBox();
        expect(box!.width).toBeGreaterThan(40);
        expect(box!.x + box!.width).toBeLessThanOrEqual(width);
        await fee.click();
        await expect(page.getByText('A fee was added after approval. The payout plan refused it.')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByRole('region', { name: 'Board' })).toBeVisible();
        await page.screenshot({ path: `${shotsDir('waybill-safe')}/heist-fix-${width}.png` });

        // Ledger tape: no column is clipped by the panel, and the page does not scroll sideways.
        const tape = page.locator('#wk-ledger-tape');
        await tape.locator('summary').click();   // the tape sits under a disclosure (in-app review 2)
        await tape.scrollIntoViewIfNeeded();
        const clipped = await page.evaluate(() => {
            const t = document.querySelector('#wk-ledger-tape table.wk-ledger-tape') as HTMLElement;
            const panel = t.closest('.wk-console__panel') as HTMLElement;
            const pr = panel.getBoundingClientRect();
            const heads = [...t.querySelectorAll('th')].map((th) => th.getBoundingClientRect().right - pr.right);
            return { overflow: panel.scrollWidth - panel.clientWidth, heads, page: document.documentElement.scrollWidth - window.innerWidth };
        });
        expect(clipped.overflow).toBeLessThanOrEqual(0);
        expect(Math.max(...clipped.heads)).toBeLessThanOrEqual(0);
        expect(clipped.page).toBeLessThanOrEqual(0);
        await page.screenshot({ path: `${shotsDir('waybill-safe')}/heist-fix-${width}-tape.png` });
    });
}

test('waybill-safe: the Livewire error dialog backdrop uses a token, not a literal colour', async ({ page }) => {
    await signUp(page);
    await page.goto('/console');
    const bg = await page.evaluate(() => {
        const d = document.createElement('dialog');
        d.id = 'livewire-error';
        document.body.appendChild(d);
        const v = getComputedStyle(d, '::backdrop').backgroundColor;
        d.remove();
        return v;
    });
    expect(bg).not.toBe('rgba(0, 0, 0, 0.6)');
});

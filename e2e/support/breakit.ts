import { expect, type Page } from '@playwright/test';
import { mkdirSync } from 'node:fs';
import { shotsDir } from './ui';

/**
 * Break It as a true side by side (design 9): for each result, the naive and Warden + Kobo columns sit on one row at
 * 1366px, each shows one big balance, and the Warden + Kobo column is never blank (its reason and rows are visible).
 */
export async function assertBreakItSideBySide(page: Page, app: string) {
    await page.setViewportSize({ width: 1366, height: 768 });
    await page.goto('/console');
    await page.waitForLoadState('networkidle');
    await page.getByRole('button', { name: 'Break It' }).click();
    const scenarios: Array<[string, string, RegExp]> = [
        ['Duplicate webhook', 'Duplicate webhook result', /Refused: same payment notification twice/],
        ['Double release', 'Double release result', /Refused: second release of the same deal/],
        ['Price changed after approval', 'Price changed after approval result', /Refused: the price changed after approval/],
        ['Payout account swapped after approval', 'Payout account swapped after approval result', /Refused: the payout account was swapped/],
    ];
    mkdirSync(shotsDir(app), { recursive: true });
    for (const [button, region, reason] of scenarios) {
        await page.locator('#wk-drawer-breakit').getByRole('button', { name: button, exact: true }).click();
        const result = page.getByRole('region', { name: region });
        await expect(result).toBeVisible({ timeout: 20_000 });
        const naive = result.locator('.wk-breakit__col--naive');
        const warden = result.locator('.wk-breakit__col--warden');
        await warden.scrollIntoViewIfNeeded();
        await expect(warden.getByText(reason)).toBeVisible();
        await expect(warden.locator('.wk-breakit__big')).toHaveText(/^₦[\d,.]+$/);
        await expect(naive.locator('.wk-breakit__big')).toHaveText(/^₦[\d,.]+$/);
        await expect(naive.getByText('Naive wallet: wrong')).toBeVisible();
        await expect(warden.getByText('Warden + Kobo: correct')).toBeVisible();
        expect(await warden.locator('.wk-breakit__rows li').count(), `${button}: Warden + Kobo rows`).toBeGreaterThan(0);
        const [n, w] = [await naive.boundingBox(), await warden.boundingBox()];
        expect(Math.abs(n!.y - w!.y), `${button}: columns are side by side`).toBeLessThan(2);
        expect(w!.x, `${button}: Warden + Kobo is the right column`).toBeGreaterThan(n!.x + n!.width - 1);
        const big = await warden.locator('.wk-breakit__big').evaluate((e) => parseFloat(getComputedStyle(e).fontSize));
        expect(big, 'the balance reads from across a room').toBeGreaterThanOrEqual(40);
        if (button === 'Duplicate webhook') await result.screenshot({ path: `${shotsDir(app)}/C2-break-it-duplicate-1366.png` });
    }
    await page.getByRole('region', { name: 'Payout account swapped after approval result' }).scrollIntoViewIfNeeded();
    await page.screenshot({ path: `${shotsDir(app)}/C2-break-it-1366.png`, fullPage: true });
}

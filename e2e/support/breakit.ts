import { expect, type Page } from '@playwright/test';
import { mkdirSync } from 'node:fs';
import { shotsDir } from './ui';

/**
 * Break It as a true side by side (design 9): for each result, the naive and Warden + Kobo columns sit on one row at
 * 1366px, each shows one big balance, and the Warden + Kobo column is never blank (its reason and rows are visible).
 */
/**
 * Review finding (Nov 2026): at 1366x768 the result row was below the fold after a scenario ran. The page now brings the result into
 * view by itself: both big balances sit inside the viewport (polled, because the scroll is smooth), with no scroll by the test.
 */
export async function assertBigBalancesInView(page: Page, region: string, what: string) {
    await expect.poll(async () => page.evaluate((name) => {
        const bigs = [...document.querySelectorAll(`[aria-label="${name}"] .wk-breakit__big`)];
        return bigs.length >= 2 && bigs.every((e) => { const b = e.getBoundingClientRect(); return b.top >= 0 && b.bottom <= window.innerHeight && b.left >= 0 && b.right <= window.innerWidth; });
    }, region), { message: `${what}: both big balances are inside the 1366x768 viewport without scrolling`, timeout: 5000 }).toBe(true);
}

export async function assertBreakItSideBySide(page: Page, app: string) {
    await page.setViewportSize({ width: 1366, height: 768 });
    await page.goto('/console');
    await page.waitForLoadState('networkidle');
    await page.getByRole('button', { name: 'Break It' }).click();
    // Opening the drawer brings its heading into view.
    await expect.poll(async () => page.evaluate(() => { const b = document.querySelector('#wk-drawer-breakit h2')!.getBoundingClientRect(); return b.top >= 0 && b.bottom <= window.innerHeight; }), { message: 'the Break It heading is in view once the drawer opens', timeout: 5000 }).toBe(true);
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
        await assertBigBalancesInView(page, region, button);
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

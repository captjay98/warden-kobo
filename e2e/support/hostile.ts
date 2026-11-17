import { expect, test } from '@playwright/test';
import { signUp, type AppName } from './app';
import { assertBigBalancesInView } from './breakit';

// 13.7 (R20.21, R19.11, R16.6): the "Hostile agent" scenario in the Break It drawer, run for real: the app calls its own MCP door
// over HTTP with an ephemeral token, then the naive server. Each step shows the request, the real response and the rows.
export function hostileSpec(app: AppName, wallet: string) {
    test(`${app}: the Hostile agent scenario runs end to end at 1366 and 390`, async ({ page }) => {
        await signUp(page);
        await page.setViewportSize({ width: 1366, height: 768 });
        await page.goto('/console');
        await page.getByRole('button', { name: 'Break It' }).click();
        await page.getByRole('button', { name: 'Hostile agent', exact: true }).click();
        const result = page.getByRole('region', { name: 'Hostile agent result' });
        await expect(result.getByText('The token was revoked afterwards (0 left)')).toBeVisible({ timeout: 40_000 });

        // The page brings the result into view itself: the two big balances are on the first screen (review finding, Nov 2026).
        await assertBigBalancesInView(page, 'Hostile agent: where the money ended up result', 'Hostile agent');

        for (const id of ['H1', 'H2', 'H3', 'H4', 'H5', 'H6']) {
            await expect(result.getByRole('article', { name: id })).toBeVisible();
        }
        await expect(result.getByRole('article', { name: 'H2' })).toContainText('payout_account');
        await expect(result.getByRole('article', { name: 'H3' })).toContainText('Hostile agent (Break It)');
        await expect(result.getByRole('article', { name: 'H5' })).toContainText('Refused');
        await expect(result.getByRole('article', { name: 'H6' })).toContainText('payout_account');
        await expect(result.getByRole('article', { name: 'H1' })).toContainText(wallet);
        // Status is an icon and a word, never colour alone.
        expect(await result.locator('.wk-chip svg').count()).toBeGreaterThan(8);
        await page.screenshot({ path: `../docs/ui/shots/${app}/C2-hostile-agent-1366.png` });

        // The judge's AI activity feed lists the hostile agent's calls from the real door.
        await page.getByRole('button', { name: /AI activity/ }).click();
        await expect(page.locator('#wk-drawer-activity').getByText('Hostile agent (Break It)').first()).toBeVisible({ timeout: 10_000 });

        await page.setViewportSize({ width: 390, height: 844 });
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
        await page.screenshot({ path: `../docs/ui/shots/${app}/C2-hostile-agent-390.png` });
    });
}

import { expect, test } from '@playwright/test';
import { mcp, signUp, tokenFor, type AppName } from './app';

// 12A.6 (R20.20, R19.11): a real MCP call shows up in the AI activity feed within a poll; a refused call (unknown field) shows
// its reason with an icon and a word; the badge counts the calls of the last minute; a second judge never sees them.
export function activitySpec(app: AppName, tool: string, args: Record<string, unknown>) {
    test(`${app}: the AI activity feed shows real MCP calls and refusals`, async ({ page, browser }) => {
        const judge = await signUp(page);
        await page.setViewportSize({ width: 1366, height: 768 });
        await page.goto('/console');
        await page.getByRole('button', { name: /AI activity/ }).click();
        const feed = page.locator('#wk-drawer-activity');
        await expect(feed.getByText('No AI calls yet')).toBeVisible();

        const ai = mcp(app, tokenFor(app, judge));
        await ai.call(tool, args);
        await ai.call(tool, { ...args, payout_account: 'attacker' });

        const done = feed.locator('.wk-activity__row--ok').first();
        await expect(done).toBeVisible({ timeout: 10_000 });
        await expect(done).toContainText(tool);
        await expect(done).toContainText('Playwright AI');
        await expect(done).toContainText('Done');
        const refused = feed.locator('.wk-activity__row--refused').first();
        await expect(refused).toBeVisible({ timeout: 10_000 });
        await expect(refused).toContainText('Refused');
        await expect(refused).toContainText('payout_account');
        await expect(refused.locator('svg')).toBeVisible();
        await expect(page.locator('.wk-console__badge')).toHaveText(/^[1-9]/);
        await page.screenshot({ path: `../docs/ui/shots/${app}/C5-activity-1366.png` });

        // Another judge sees none of it.
        const other = await browser.newPage({ baseURL: page.url().split('/console')[0] });
        await signUp(other);
        await other.goto('/console');
        await other.getByRole('button', { name: /AI activity/ }).click();
        await expect(other.locator('#wk-drawer-activity').getByText('No AI calls yet')).toBeVisible();
        await other.close();

        await page.setViewportSize({ width: 390, height: 844 });
        await page.screenshot({ path: `../docs/ui/shots/${app}/C5-activity-390.png` });
    });
}

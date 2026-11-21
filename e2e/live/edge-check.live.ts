import { expect, test } from '@playwright/test';
import { base, judgeSession } from './support';

// Edge-landing post-deploy check (E3.2): sign-in page, judge sandbox start, Break It drawer. Reads the code from the environment only.
test('edge: sign-in page, judge start and Break It drawer', async ({ page }) => {
    const r = await page.goto('/sign-in');
    expect(r?.status()).toBe(200);
    await expect(page.locator('form').first()).toBeVisible();

    await judgeSession(page);
    await page.setViewportSize({ width: 1366, height: 768 });
    await page.goto('/console');
    await page.getByRole('button', { name: 'Break It' }).click();
    const drawer = page.locator('#wk-drawer-breakit');
    await expect(drawer).toBeVisible();
    await expect(drawer).not.toBeEmpty();
    expect(base()).toContain('cloudfront.net');
});

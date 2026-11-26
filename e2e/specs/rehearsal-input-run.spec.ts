import { expect, test } from '@playwright/test';
import { signUp } from '../support/app';

// Video rehearsal defect (19 Nov 2026): the user's chat bubble must not touch the line above it.
for (const [w, h] of [[1440, 900], [1024, 768], [390, 844], [360, 800]] as const) {
    test(`chat: the user bubble keeps its distance from the line above at ${w}x${h}`, async ({ page }) => {
        await signUp(page);
        await page.setViewportSize({ width: w, height: h });
        await page.goto('/chat');
        await page.getByLabel('What do you need?').fill('10 bags of layer feed under ₦190,000');
        await page.getByRole('button', { name: 'Ask the agent' }).click();
        const bubble = page.locator('.ir-bubble').first();
        await expect(bubble).toBeVisible({ timeout: 20_000 });
        const gap = await page.evaluate(() => {
            const b = document.querySelector('.ir-bubble')!.getBoundingClientRect();
            const head = document.querySelector('.ir-chat-head')!.getBoundingClientRect();
            return b.top - head.bottom;
        });
        expect(gap, 'bubble touches the intro text above it').toBeGreaterThanOrEqual(12);
    });
}

import { test, expect } from '@playwright/test';
import { writeFileSync } from 'node:fs';
import { judgeSignUp } from './support';

// Measurement 1 (20 Nov 2026): new judge, console with sample deal, one Break It attack, sign out, sign in. Times per step.
const app = process.env.WK_LIVE_APP ?? 'waybill-safe';
const t: Record<string, number> = {};
async function step<T>(name: string, fn: () => Promise<T>): Promise<T> {
    const s = Date.now();
    try { return await fn(); } finally { t[name] = Date.now() - s; console.log(`STEP ${app} ${name} ${t[name]}ms`); }
}

test(`${app}: judge sign-up, console, Break It, sign out, sign in`, async ({ page }) => {
    test.skip(process.env.WK_LIVE_SIGNUP !== '1', 'creates a judge account: run with WK_LIVE_SIGNUP=1');
    const name = `M${Date.now().toString(36)}`;
    await step('signup', async () => {
        await judgeSignUp(page, name);
        await expect(page).toHaveURL(/console/);
    });
    writeFileSync(`/tmp/wk-judge-${app}.txt`, name);
    await step('console-sample-deal', async () => {
        await page.waitForLoadState('networkidle');
        const body = await page.locator('body').innerText();
        console.log(`CONSOLE ${app} deal-link-count ${await page.locator('a[href*="/deals/"], a[href*="/deal/"]').count()} text-has-deal ${/deal/i.test(body)}`);
        expect(body).toMatch(/deal/i);
    });
    await step('break-it-open', async () => {
        await page.setViewportSize({ width: 1366, height: 768 });
        await page.getByRole('button', { name: 'Break It' }).click();
        await expect(page.locator('#wk-drawer-breakit').getByText(/Stolen: ₦0 of/)).toBeVisible();
    });
    await step('attack-duplicate-webhook', async () => {
        const d = page.locator('#wk-drawer-breakit');
        await d.getByRole('button', { name: 'Duplicate webhook' }).click();
        await expect(d.getByRole('heading', { name: 'Duplicate webhook' }).first()).toBeVisible({ timeout: 60_000 });
        await expect(d.getByText(/Refused: same payment notification twice/)).toBeVisible();
        await expect(d.getByText(/Stolen: ₦0 of/)).toBeVisible();
        console.log(`STOLEN ${app} ${(await d.getByText(/Stolen: /).first().innerText()).trim()}`);
    });
    await step('signout', async () => {
        const token = await page.locator('meta[name=csrf-token]').getAttribute('content');
        const r = await page.request.post('/judge/logout', { headers: { 'X-CSRF-TOKEN': token ?? '' }, maxRedirects: 0 });
        console.log(`LOGOUT ${app} status ${r.status()}`);
        expect([200, 302]).toContain(r.status());
        await page.goto('/console');
        await expect(page).not.toHaveURL(/\/console$/);
    });
    await step('signin', async () => {
        await page.goto('/judge/login');
        await page.getByLabel('Judge name').fill(name);
        await page.getByLabel('Password').fill('live-check-password-1');
        await page.getByRole('button', { name: 'Sign in' }).click();
        await expect(page).toHaveURL(/console/);
        await page.waitForLoadState('networkidle');
    });
});

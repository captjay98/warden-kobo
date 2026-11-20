import { test, expect } from '@playwright/test';
import { readFileSync, existsSync, unlinkSync } from 'node:fs';

// Measurement 2 (20 Nov 2026): load the sign-in page, send nothing while Aurora pauses, then time the sign-in POST and the next page load.
const app = process.env.WK_LIVE_APP ?? 'waybill-safe';
test(`${app}: first sign-in after idle`, async ({ page }) => {
    test.setTimeout(1_500_000);
    const name = readFileSync(`/tmp/wk-judge-${app}.txt`, 'utf8').trim();
    await page.goto('/judge/login');
    await page.getByLabel('Judge name').fill(name);
    await page.getByLabel('Password').fill('live-check-password-1');
    const gate = process.env.WK_GATE;
    if (gate) { while (!existsSync(gate)) await new Promise((r) => setTimeout(r, 2000)); unlinkSync(gate); }
    let sawWaking = false;
    const poll = setInterval(async () => { try { if (await page.getByText(/Waking up the database/).first().isVisible()) sawWaking = true; } catch { /* navigating */ } }, 250);
    const posted = page.waitForResponse((r) => r.url().includes('/judge/login') && r.request().method() === 'POST', { timeout: 120_000 });
    const s = Date.now();
    await page.getByRole('button', { name: 'Sign in' }).click();
    const resp = await posted;
    const tPost = Date.now() - s;
    await expect(page).toHaveURL(/console/, { timeout: 120_000 });
    await page.waitForLoadState('load');
    const tFirstPage = Date.now() - s;
    clearInterval(poll);
    const s2 = Date.now();
    await page.goto('/console');
    const tNext = Date.now() - s2;
    console.log(`IDLE ${app} postStatus=${resp.status()} post_ms=${tPost} to_signed_in_page_ms=${tFirstPage} next_load_ms=${tNext} waking_line=${sawWaking} at=${new Date().toISOString()}`);
});

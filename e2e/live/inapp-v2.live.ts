import { test, expect } from '@playwright/test';
import { mkdirSync, appendFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { judgeSession, startOver } from './support';

// Post-redeploy check of the in-app UI v2 on the LIVE apps. WK_LIVE_URL, WK_LIVE_CODE, WK_LIVE_APP come from the environment only.
const app = process.env.WK_LIVE_APP ?? 'waybill-safe';
const raw = /\b(landing|accounts|console|about|outcomes|next|inbox|wk)\.[a-z_]+\.[a-z_.0-9]+/;
const dir = resolve(process.cwd(), '../docs/ui/shots', app);
const log = resolve(process.cwd(), '../docs/notes/walkthrough-log/inapp-v2-live.log');
const out = (s: string) => { mkdirSync(resolve(log, '..'), { recursive: true }); appendFileSync(log, `${app} ${s}\n`); };
const attacks = ['Duplicate webhook', 'Double release', 'Price changed', 'Account swapped', 'Hostile agent'];

test(`${app}: in-app v2 live`, async ({ page }) => {
    mkdirSync(dir, { recursive: true });
    await judgeSession(page);
    expect(await startOver(page), 'the judge console opens').toBe(200);
    await page.setViewportSize({ width: 1366, height: 768 });
    await page.goto('/console');
    await page.waitForLoadState('networkidle');
    expect(await page.locator('body').innerText()).not.toMatch(raw);
    await page.screenshot({ path: `${dir}/inapp-v2-live-console-1366.png`, fullPage: true });
    await page.setViewportSize({ width: 390, height: 844 });
    await page.screenshot({ path: `${dir}/inapp-v2-live-console-390.png`, fullPage: true });
    out('console loads, no raw key');

    await page.setViewportSize({ width: 1366, height: 768 });
    await page.getByRole('button', { name: 'Break It' }).click();
    const drawer = page.locator('#wk-drawer-breakit');
    await expect(drawer).toBeVisible();
    await expect(drawer.getByText(/Stolen: ₦0 of/)).toBeVisible({ timeout: 60_000 });
    for (const a of attacks) await expect(drawer.getByText(a, { exact: true }).first()).toBeVisible();
    out(`break it open, ${attacks.length} attacks visible (total buttons ${await drawer.getByRole('button').count()})`);
    expect(await drawer.innerText()).not.toMatch(raw);
    await drawer.getByRole('button', { name: 'Close' }).click();

    await page.getByRole('button', { name: 'Connect your own AI' }).click();
    const connect = page.locator('#wk-drawer-connect');
    await expect(connect).toBeVisible();
    await expect(connect.getByLabel('Name this connection')).toBeVisible();
    expect(await connect.innerText()).not.toMatch(raw);
    out('connect your own AI opens');
});

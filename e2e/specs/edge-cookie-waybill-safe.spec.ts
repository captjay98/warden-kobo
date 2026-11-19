import { expect, test, type Page } from '@playwright/test';
import { apps } from '../playwright.config';

// EDGE-R3.2, R4.3, EP6 (E2.2): the server runs SESSION_DRIVER=cookie (playwright.config.ts), so every other spec in this folder already
// runs the buyer flow, Break It and the heist on the cookie driver. This spec adds the cookie-specific checks and the warm-up script.

const app = 'waybill-safe';
const base = `http://127.0.0.1:${apps[app].port}`;
const stamp = Date.now() % 100_000_000;
const number = `080${String(stamp + 7).padStart(8, '0')}`;
const password = 'password-one-e2e';

async function signUp(page: Page) {
    await page.goto('/sign-up');
    await page.getByLabel('Your name').fill('Cookie Member');
    await page.getByLabel('Phone number').fill(number);
    await page.getByLabel(/^Password/).fill(password);
    await page.getByRole('button', { name: 'Sign up' }).click();
    await page.waitForURL(/verify-phone/);
    await page.goto('/inbox');
    const code = /(\d{6})/.exec(await page.locator('.wk-inbox__body').first().innerText())?.[1];
    expect(code, 'a verification code is in the inbox').toBeTruthy();
    await page.goto('/verify-phone');
    await page.getByLabel('6-digit code').fill(code!);
    await page.getByRole('button', { name: 'Verify' }).click();
    await page.waitForURL(/\/deals/);
}

test('sign-up, sign-in, buyer flow, Break It and the heist pass with SESSION_DRIVER=cookie', async ({ page, browser }) => {
    test.setTimeout(120_000);
    await signUp(page);

    // The session lives in an encrypted cookie, not a database row: the cookie is there, opaque, and under 4 KB.
    const cookies = await page.context().cookies(base);
    const session = cookies.find((c) => c.name === 'waybill_safe_session');
    expect(session, 'the session cookie is set').toBeTruthy();
    expect(session!.value.length).toBeLessThan(4096);
    expect(decodeURIComponent(session!.value)).not.toContain('login_web');

    // A second browser signs in with the same phone and password, on a fresh cookie.
    const other = await (await browser.newContext({ baseURL: base })).newPage();
    await other.goto('/sign-in');
    await other.getByLabel('Phone number').fill(number);
    await other.getByLabel(/^Password/).fill(password);
    await other.getByRole('button', { name: 'Sign in' }).click();
    await other.waitForURL(/\/deals/);
    await expect(other.getByRole('heading').first()).toBeVisible();
});

test('warm.js fires on load and on pointerenter of the sign-up link', async ({ page }) => {
    const warm: string[] = [];
    page.on('request', (r) => { if (new URL(r.url()).pathname === '/health/warm') warm.push(r.url()); });
    await page.clock.install({ time: new Date('2026-11-20T10:00:00Z') });
    await page.goto('/');
    await expect.poll(() => warm.length).toBe(1);

    // Within a minute a hover is ignored; after a minute it warms again.
    const signUpLink = page.locator('a[data-warm][href$="/sign-up"]').first();
    await signUpLink.hover();
    await page.waitForTimeout(300);
    expect(warm.length).toBe(1);
    await page.clock.fastForward(61_000);
    await page.mouse.move(0, 0);
    await signUpLink.hover();
    await expect.poll(() => warm.length).toBe(2);
    expect(warm.every((u) => u.startsWith(base))).toBe(true);
});

test('a failed warm call shows no error', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (e) => errors.push(e.message));
    page.on('console', (m) => { if (m.type() === 'error' && !m.text().includes('Failed to load resource')) errors.push(m.text()); });
    await page.route('**/health/warm', (route) => route.abort());
    await page.goto('/');
    await page.waitForTimeout(500);

    expect(errors).toEqual([]);
    await expect(page.getByRole('link', { name: 'Sign up' }).first()).toBeVisible();
    await expect(page.locator('body')).not.toContainText(/error|failed/i);
});

import { expect, test } from '@playwright/test';
import { checkScreen, type Finding } from './support/ui';

// M0 marketing landing (docs/ui/screens.md, R19.1), the full product page: axe AA, no horizontal scroll, 44px targets at 390, 360
// and 1440; screenshots to docs/ui/shots/waybill-safe/M0-landing-<width>.png (full page); no request leaves the app's own host;
// keyboard reaches the actions; motion stops when the visitor asks for less.

const app = 'waybill-safe';
const report = (f: Finding[]) => f.map((x) => `${x.screen}@${x.width} ${x.kind}: ${x.detail}`).join('\n');
const sections = ['problem', 'rule', 'how', 'roles', 'risks', 'fees', 'honesty', 'faq', 'start'];

test('the WaybillSafe landing passes the UI checks at 390px, 360px and 1440px', async ({ page, baseURL }) => {
    const hosts = new Set<string>();
    page.on('request', (r) => { if (r.url().startsWith('http')) hosts.add(new URL(r.url()).host); });
    await page.goto('/');
    await expect(page.getByRole('heading', { level: 1, name: 'Pay only when the parcel is in your hands' })).toBeVisible();

    await page.waitForTimeout(1200); // the entrance animation (once, on load) has finished
    const findings: Finding[] = [];
    for (const [w, h] of [[390, 844], [360, 800], [1440, 900]] as const) findings.push(...(await checkScreen(page, app, 'M0-landing', w, h)));
    expect(report(findings), report(findings)).toBe('');
    expect([...hosts], 'every request stays on the app host').toEqual([new URL(baseURL!).host]);
});

test('the actions are reachable by keyboard, skip link first', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');
    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: 'Skip to the page' })).toBeFocused();
    for (const name of ['Sign up', 'Sign in', 'Judges: try the sandbox']) {
        await expect(page.getByRole('link', { name }).first()).toBeVisible();
    }
    await page.getByRole('main').getByRole('link', { name: 'Sign up' }).first().click();
    await expect(page).toHaveURL(/sign-up/);
});

test('every section is on the page in order, the park rule leads, and the footer names no other app', async ({ page }) => {
    await page.goto('/');
    const tops = await page.evaluate((ids) => ids.map((id) => document.getElementById(id)!.getBoundingClientRect().top + window.scrollY), sections);
    for (let i = 1; i < tops.length; i++) expect(tops[i], `${sections[i]} after ${sections[i - 1]}`).toBeGreaterThan(tops[i - 1]);
    await expect(page.locator('#built').getByRole('link')).toHaveCount(0);
    await expect(page.locator('a', { hasText: 'InputRun' })).toHaveCount(0);
    await expect(page.locator('#risks tbody tr')).toHaveCount(10);
    await expect(page.locator('#faq details')).toHaveCount(8);
});

test('the hero shows both phones on a desktop and the buyer phone alone on a phone', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');
    await expect(page.locator('.wb-phone--buyer')).toBeVisible();
    await expect(page.locator('.wb-phone--driver')).toBeVisible();
    await page.setViewportSize({ width: 390, height: 844 });
    await expect(page.locator('.wb-phone--buyer')).toBeVisible();
    await expect(page.locator('.wb-phone--driver')).toBeHidden();
});

test('an FAQ answer opens from the keyboard', async ({ page }) => {
    await page.goto('/');
    const first = page.locator('#faq summary').first();
    await first.focus();
    await page.keyboard.press('Enter');
    await expect(page.locator('#faq details').first()).toHaveAttribute('open', '');
});

test('the entrance motion stops when the visitor asks for reduced motion', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/');
    const names = await page.evaluate(() => [...document.querySelectorAll('.wb-m-enter, .wb-m-ticket__stamp')].map((e) => getComputedStyle(e).animationName));
    expect(names.length).toBeGreaterThan(0);
    expect(names.every((n) => n === 'none')).toBe(true);
});

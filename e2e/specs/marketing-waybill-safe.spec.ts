import { expect, test } from '@playwright/test';
import { checkScreen, type Finding } from '../support/ui';

// M0 marketing landing (docs/ui/screens.md, R19.1), landing v4 (the hero, nine sections and the close): axe AA, no horizontal scroll, 44px targets at 390, 360
// and 1440; screenshots to docs/ui/shots/waybill-safe/M0-landing-<width>.png (full page); no request leaves the app's own host;
// keyboard reaches the actions; motion stops when the visitor asks for less.

const app = 'waybill-safe';
const report = (f: Finding[]) => f.map((x) => `${x.screen}@${x.width} ${x.kind}: ${x.detail}`).join('\n');
const sections = ['promises', 'how', 'money', 'product', 'roles', 'nigeria', 'safety', 'rob', 'judges', 'start'];

test('the WaybillSafe landing passes the UI checks at 390px, 360px and 1440px', async ({ page, baseURL }) => {
    const hosts = new Set<string>();
    page.on('request', (r) => { if (r.url().startsWith('http')) hosts.add(new URL(r.url()).host); });
    await page.goto('/');
    await expect(page.getByRole('heading', { level: 1, name: "The trust layer for Nigeria's online trade." })).toBeVisible();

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

test('the sections after the hero are on the page in order, the footer names no other app, and the details sit on About', async ({ page }) => {
    await page.goto('/');
    const tops = await page.evaluate((ids) => ids.map((id) => document.getElementById(id)!.getBoundingClientRect().top + window.scrollY), sections);
    for (let i = 1; i < tops.length; i++) expect(tops[i], `${sections[i]} after ${sections[i - 1]}`).toBeGreaterThan(tops[i - 1]);
    await expect(page.locator('#built').getByRole('link', { name: 'InputRun' })).toHaveCount(0);
    await expect(page.locator('a', { hasText: 'InputRun' })).toHaveCount(0);
    await expect(page.locator('main section')).toHaveCount(10);
    await page.locator('#start').getByRole('link', { name: 'About this demo' }).click();
    await expect(page).toHaveURL(/\/about$/);
    await expect(page.locator('.wb-about-faq details')).toHaveCount(3);
});

test('the hero shows only the buyer\'s phone, set well below the header, inside the first screen at 1440', async ({ page }) => {
    for (const [w, h] of [[1440, 900], [1024, 768], [390, 844]] as const) {
        await page.setViewportSize({ width: w, height: h });
        await page.goto('/');
        const hero = page.locator('#top');
        await expect(hero.locator('img')).toHaveCount(1);
        await expect(hero.locator('.wb-v3-phone img')).toBeVisible();
        await expect(hero.locator('.wb-v3-browser')).toHaveCount(0);
        await expect(hero.locator('dl')).toHaveCount(0);
        await expect(hero.getByText('Real app · sandbox data')).toHaveCount(0); // owner, 21 Nov: no label on the hero phone
        expect(await hero.locator('img').evaluateAll((els) => els.every((e) => (e as HTMLImageElement).complete && (e as HTMLImageElement).naturalWidth > 0))).toBe(true);
        const bar = (await page.locator('header').first().boundingBox())!;
        const h1 = (await hero.locator('h1').boundingBox())!;
        expect(h1.y - (bar.y + bar.height), `space between the header and the h1 at ${w}`).toBeGreaterThanOrEqual(w >= 1024 ? 64 : 32);
        if (w >= 1024) {
            const art = (await hero.locator('.wb-v4-hero__art').boundingBox())!;
            expect(art.y + art.height, `the phone ends inside the first screen at ${w}`).toBeLessThan(h);
            await expect(page.locator('#promises h2')).not.toBeInViewport();
        }
    }
});

test('the live heist total replaces the fallback line after load, with no layout shift, and a failed call leaves the fallback', async ({ page }) => {
    await page.route('**/wk/heist-total', (r) => r.fulfill({ json: { tried: 12, stolen_minor: 0 } }));
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');
    const total = page.locator('[data-heist-total]');
    await expect(total).toHaveText('12 heists tried, ₦0 stolen');
    const h1 = (await total.boundingBox())!.height;
    await page.unroute('**/wk/heist-total');
    await page.route('**/wk/heist-total', (r) => r.abort());
    await page.reload();
    await expect(total).toHaveText('Every try is counted here.');
    expect((await total.boundingBox())!.height, 'same height with the fallback').toBe(h1);
});

test('the entrance motion stops when the visitor asks for reduced motion', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/');
    const names = await page.evaluate(() => [...document.querySelectorAll('.wb-m-enter, .wb-m-ticket__stamp')].map((e) => getComputedStyle(e).animationName));
    expect(names.length).toBeGreaterThan(0);
    expect(names.every((n) => n === 'none')).toBe(true);
});

// Width: the content column is 1264px from 1392px up (no gutter, 88px margins at 1440), 32px gutters below that, 24px at 768, 16px on phones.
test('the content container: 1264px at 1440, 32px gutters at 1280, 24px at 768, 16px at 390, and nothing scrolls sideways', async ({ page }) => {
    await page.goto('/');
    for (const [w, content, gutter] of [[1920, 1264, 0], [1440, 1264, 0], [1280, 1216, 32], [768, 720, 24], [390, 358, 16]] as const) {
        await page.setViewportSize({ width: w, height: 900 });
        const m = await page.locator('main .wb-m-wrap').first().evaluate((e) => ({ w: e.getBoundingClientRect().width, p: parseFloat(getComputedStyle(e).paddingLeft), o: document.documentElement.scrollWidth - innerWidth }));
        expect(m.p, `gutter at ${w}`).toBe(gutter);
        expect(Math.round(m.w - 2 * m.p), `content at ${w}`).toBe(content);
        expect(m.o, `overflow at ${w}`).toBeLessThanOrEqual(0);
    }
});

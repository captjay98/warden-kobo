import { expect, test } from '@playwright/test';
import { checkScreen, type Finding } from '../support/ui';
import { desktopLayout } from '../support/ui-input-run';

// M0 marketing landing (docs/ui/screens.md, R19.1): axe AA, no horizontal scroll, 44px targets at 390, 360 and 1440;
// screenshots to docs/ui/shots/input-run/M0-landing-<width>.png; no request leaves the app's own host; keyboard reaches the actions.

const app = 'input-run';
const report = (f: Finding[]) => f.map((x) => `${x.screen}@${x.width} ${x.kind}: ${x.detail}`).join('\n');

test('the InputRun landing passes the UI checks at 390px, 360px and 1440px', async ({ page, baseURL }) => {
    const hosts = new Set<string>();
    page.on('request', (r) => { if (r.url().startsWith('http')) hosts.add(new URL(r.url()).host); });
    await page.goto('/');
    await expect(page.getByRole('heading', { level: 1, name: 'AI procurement for Nigerian farms, from feed mill to farm gate.' })).toBeVisible();

    await page.waitForTimeout(1200); // the entrance animation (once, on load) has finished
    const findings: Finding[] = [];
    for (const [w, h] of [[390, 844], [360, 800], [1440, 900]] as const) findings.push(...(await checkScreen(page, app, 'M0-landing', w, h)));
    findings.push(...(await desktopLayout(page, 'M0-landing', { primary: false })));
    expect(report(findings), report(findings)).toBe('');
    expect([...hosts], 'every request stays on the app host').toEqual([new URL(baseURL!).host]);
});

test('the actions are reachable by keyboard, skip link first', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 768 });
    await page.goto('/');
    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: 'Skip to the page' })).toBeFocused();
    for (const name of ['Sign up', 'Sign in', 'Judges: try the sandbox']) {
        await expect(page.getByRole('link', { name }).first()).toBeVisible();
    }
    await page.getByRole('link', { name: 'Sign up' }).first().click();
    await expect(page).toHaveURL(/sign-up/);
});

const SECTIONS = ['order', 'promise', 'agent', 'flow', 'payout', 'screens', 'people', 'local', 'checks', 'heist', 'sandbox', 'begin'];

test('the page has twelve sections in order; no other app is named or linked; the details sit on About', async ({ page }) => {
    await page.goto('/');
    const tops = await page.evaluate((ids) => ids.map((id) => document.getElementById(id)!.getBoundingClientRect().top + window.scrollY), SECTIONS);
    for (let i = 1; i < tops.length; i++) expect(tops[i], `${SECTIONS[i]} follows ${SECTIONS[i - 1]}`).toBeGreaterThan(tops[i - 1]);
    await expect(page.locator('main section')).toHaveCount(12);
    await expect(page.locator('a', { hasText: 'WaybillSafe' })).toHaveCount(0);
    await page.locator('#built').getByRole('link', { name: 'About this demo' }).click();
    await expect(page).toHaveURL(/\/about$/);
    await expect(page.locator('.ir-faq details')).toHaveCount(2);   // in-app review 10(h): About keeps the questions a judge asks
});

test('the hero shows only the farmer\'s phone, set well below the header, inside the first screen at 1440 and 1024', async ({ page }) => {
    for (const [w, h] of [[1440, 900], [1024, 768], [390, 844]] as const) {
        await page.setViewportSize({ width: w, height: h });
        await page.goto('/');
        const hero = page.locator('#order');
        await expect(hero.locator('img')).toHaveCount(1);
        await expect(hero.locator('.ir-v4-phone img')).toBeVisible();
        await expect(hero.getByText('Real app · sandbox data')).toHaveCount(0); // owner, 21 Nov: no label on the hero phone
        await expect(hero).toContainText('Sample Feed Mill Catalog');
        const bar = (await page.locator('header').first().boundingBox())!;
        const h1 = (await hero.locator('h1').boundingBox())!;
        expect(h1.y - (bar.y + bar.height), `space between the header and the h1 at ${w}`).toBeGreaterThanOrEqual(w >= 1024 ? 64 : 32);
        if (w >= 1024) {
            const art = (await hero.locator('.ir-v4-hero__art').boundingBox())!;
            expect(art.y + art.height, `the phone ends inside the first screen at ${w}`).toBeLessThan(h);
            await expect(page.locator('#promise h2')).not.toBeInViewport();
        }
    }
});

test('the top bar anchors land on their sections', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');
    await page.getByRole('navigation', { name: 'Main' }).getByRole('link', { name: 'Try to rob it' }).click();
    await expect(page).toHaveURL(/#heist$/);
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

test('with reduced motion the hero does not animate', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/');
    expect(await page.locator('.ir-m-enter').first().evaluate((e) => getComputedStyle(e).animationName)).toBe('none');
});

// Dark, from the system setting with no stored choice (docs/ui/screens.md "Dark mode"): axe AA clean and no horizontal scroll.
test.describe('system dark', () => {
    test.use({ colorScheme: 'dark' });

    test('the InputRun landing is drawn dark and passes the UI checks at 390px, 360px and 1440px', async ({ page }) => {
        await page.goto('/');
        expect(await page.evaluate(() => getComputedStyle(document.documentElement).colorScheme)).toBe('dark');
        await page.waitForTimeout(1200);
        const findings: Finding[] = [];
        for (const [w, h] of [[390, 844], [360, 800], [1440, 900]] as const) findings.push(...(await checkScreen(page, app, 'M0-landing-dark', w, h)));
        findings.push(...(await desktopLayout(page, 'M0-landing-dark', { primary: false })));
        expect(report(findings), report(findings)).toBe('');
    });
});

// Width: the content column is 1264px from 1392px up (no gutter, 88px margins at 1440), 32px gutters below that, 24px at 768, 16px on phones.
test('the content container: 1264px at 1440, 32px gutters at 1280, 24px at 768, 16px at 390, and nothing scrolls sideways', async ({ page }) => {
    await page.goto('/');
    for (const [w, content, gutter] of [[1920, 1264, 0], [1440, 1264, 0], [1280, 1216, 32], [768, 720, 24], [390, 358, 16]] as const) {
        await page.setViewportSize({ width: w, height: 900 });
        const m = await page.locator('main .ir-m-wrap').first().evaluate((e) => ({ w: e.getBoundingClientRect().width, p: parseFloat(getComputedStyle(e).paddingLeft), o: document.documentElement.scrollWidth - innerWidth }));
        expect(m.p, `gutter at ${w}`).toBe(gutter);
        expect(Math.round(m.w - 2 * m.p), `content at ${w}`).toBe(content);
        expect(m.o, `overflow at ${w}`).toBeLessThanOrEqual(0);
    }
});

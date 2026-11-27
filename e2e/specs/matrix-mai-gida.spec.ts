import { expect, test } from '@playwright/test';
import { signUp } from '../support/app';
import { checkScreen, type Finding } from '../support/ui';

// M4.2 (MG-R11 to MG-R13): MaiGida's web surfaces and its Flutter Web app at 1440, 1024, 390 and 360 pixels. Each screen and
// width gets the shared checks of support/ui.ts: axe WCAG 2.2 AA, no horizontal scroll, 44px targets, one-row header, and at
// 390px the keyboard, third-party and colour-only checks. Screenshots land in docs/ui/shots/mai-gida/ (PNG is gitignored).

const widths: Array<[number, number]> = [[1440, 900], [1024, 768], [390, 844], [360, 800]];

async function matrix(page: import('@playwright/test').Page, screen: string): Promise<Finding[]> {
    const found: Finding[] = [];
    for (const [w, h] of widths) found.push(...(await checkScreen(page, 'mai-gida', screen, w, h)));
    return found;
}

const report = (found: Finding[]) => found.map((f) => `${f.screen}@${f.width} ${f.kind}: ${f.detail}`).join('\n');

test('landing at four widths', async ({ page }) => {
    await page.goto('/');
    expect(report(await matrix(page, 'landing'))).toBe('');
});

test('about at four widths', async ({ page }) => {
    await page.goto('/about');
    expect(report(await matrix(page, 'about'))).toBe('');
});

test('shared preview at four widths', async ({ page }) => {
    await page.goto('/l/not-a-real-token');
    expect(report(await matrix(page, 'preview'))).toBe('');
});

test('judge console at four widths', async ({ page }) => {
    await signUp(page);
    await page.goto('/console');
    await expect(page.locator('main')).toBeVisible();
    expect(report(await matrix(page, 'console'))).toBe('');
});

test('Flutter Web app opens under /app/ from its own origin, at four widths', async ({ page }) => {
    const failed: string[] = [];
    const foreign: string[] = [];
    page.on('requestfailed', (r) => failed.push(`${r.url()} ${r.failure()?.errorText ?? ''}`));
    page.on('request', (r) => {
        const u = new URL(r.url());
        if (u.protocol.startsWith('http') && u.host !== new URL(page.url() || 'http://127.0.0.1').host && u.host !== '127.0.0.1:' + new URL(test.info().project.use.baseURL!).port) foreign.push(u.host);
    });
    const errors: string[] = [];
    page.on('pageerror', (e) => errors.push(e.message));

    await page.goto('/app/');
    // Flutter paints into a canvas inside <flt-glass-pane> once it has booted.
    await page.waitForSelector('flt-glass-pane, flutter-view', { timeout: 30_000 });
    for (const [w, h] of widths) {
        await page.setViewportSize({ width: w, height: h });
        await page.waitForTimeout(600);
        await page.screenshot({ path: `../docs/ui/shots/mai-gida/app-${w}.png` });
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        expect(overflow, `horizontal scroll at ${w}`).toBeLessThanOrEqual(0);
    }

    expect(errors, 'page errors').toEqual([]);
    expect(failed.filter((f) => !f.includes('/api/v1/')), 'failed asset requests').toEqual([]);
    expect([...new Set(foreign)], 'requests to another host').toEqual([]);
});

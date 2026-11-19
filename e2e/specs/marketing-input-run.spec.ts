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
    await expect(page.getByRole('heading', { level: 1, name: 'Buy feed with an AI that cannot pay' })).toBeVisible();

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

const SECTIONS = ['order', 'distance', 'flow', 'drafts-only', 'own-ai', 'people', 'break-it', 'numbers', 'honest', 'questions', 'begin', 'package'];

test('the page has all twelve sections in order; no other app is named or linked', async ({ page }) => {
    await page.goto('/');
    const tops = await page.evaluate((ids) => ids.map((id) => document.getElementById(id)!.getBoundingClientRect().top + window.scrollY), SECTIONS);
    for (let i = 1; i < tops.length; i++) expect(tops[i], `${SECTIONS[i]} follows ${SECTIONS[i - 1]}`).toBeGreaterThan(tops[i - 1]);
    await expect(page.locator('#package').getByRole('link')).toHaveCount(0);
    await expect(page.locator('a', { hasText: 'WaybillSafe' })).toHaveCount(0);
    // The hero is the product: at 1440 the headline, the conversation and the approval card are all in the first screen.
    await page.setViewportSize({ width: 1440, height: 900 });
    await expect(page.locator('#order .ir-thread')).toBeVisible();
    await expect(page.locator('#order .ir-approve')).toContainText('Approve this exact order');
    const box = await page.locator('#order .ir-approve').boundingBox();
    expect(box!.y + box!.height, 'the approval card ends inside the first screen').toBeLessThan(900);
    await expect(page.locator('.ir-m-card, article')).toHaveCount(0);
});

test('the FAQ opens and closes from the keyboard, and the anchors in the top bar land on their sections', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');
    const first = page.locator('#questions summary').first();
    await first.focus();
    await page.keyboard.press('Enter');
    await expect(page.locator('#questions details').first()).toHaveAttribute('open', '');
    await page.keyboard.press('Enter');
    await expect(page.locator('#questions details').first()).not.toHaveAttribute('open', '');
    await page.getByRole('navigation', { name: 'Main' }).getByRole('link', { name: 'Your own AI' }).click();
    await expect(page).toHaveURL(/#own-ai$/);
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

// Width (owner feedback "too much padding left and right"): up to 1360px with 32px gutters from 1280px, 24px at 768px, 16px on phones.
test('the content container is wide: 1360px at 1440, 32px gutters at 1280, 24px at 768, 16px at 390, and nothing scrolls sideways', async ({ page }) => {
    await page.goto('/');
    for (const [w, content, gutter] of [[1920, 1360, 32], [1440, 1360, 32], [1280, 1216, 32], [768, 720, 24], [390, 358, 16]] as const) {
        await page.setViewportSize({ width: w, height: 900 });
        const m = await page.locator('main .ir-m-wrap').first().evaluate((e) => ({ w: e.getBoundingClientRect().width, p: parseFloat(getComputedStyle(e).paddingLeft), o: document.documentElement.scrollWidth - innerWidth }));
        expect(m.p, `gutter at ${w}`).toBe(gutter);
        expect(Math.round(m.w - 2 * m.p), `content at ${w}`).toBe(content);
        expect(m.o, `overflow at ${w}`).toBeLessThanOrEqual(0);
    }
});

test('the hero left column carries the three facts under the buttons, and the tool calls use the real tool names', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');
    await expect(page.locator('#order .ir-why li')).toHaveCount(3);
    const calls = await page.locator('#order .ir-step code').allTextContents();
    expect(calls.map((c) => c.split('(')[0])).toEqual(['search_catalog', 'compare_offers', 'draft_order']);
    const head = await page.locator('.ir-o__head').boundingBox();
    const win = await page.locator('#order .ir-window').boundingBox();
    expect(Math.abs((head!.y + head!.height) - (win!.y + win!.height)), 'hero columns end within 100px of each other').toBeLessThan(100);
});

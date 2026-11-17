import { expect, test } from '@playwright/test';
import { checkScreen, type Finding } from './support/ui';

// M0 marketing landing (docs/ui/screens.md, R19.1): axe AA, no horizontal scroll, 44px targets at 390, 360 and 1366;
// screenshots to docs/ui/shots/input-run/M0-landing-<width>.png; no request leaves the app's own host; keyboard reaches the actions.

const app = 'input-run';
const report = (f: Finding[]) => f.map((x) => `${x.screen}@${x.width} ${x.kind}: ${x.detail}`).join('\n');

test('the InputRun landing passes the UI checks at 390px, 360px and 1366px', async ({ page, baseURL }) => {
    const hosts = new Set<string>();
    page.on('request', (r) => { if (r.url().startsWith('http')) hosts.add(new URL(r.url()).host); });
    await page.goto('/');
    await expect(page.getByRole('heading', { level: 1, name: 'Buy feed with an AI that cannot pay' })).toBeVisible();

    await page.waitForTimeout(1200); // the entrance animation (once, on load) has finished
    const findings: Finding[] = [];
    for (const [w, h] of [[390, 844], [360, 800], [1366, 768]] as const) findings.push(...(await checkScreen(page, app, 'M0-landing', w, h)));
    expect(report(findings), report(findings)).toBe('');
    expect([...hosts], 'every request stays on the app host').toEqual([new URL(baseURL!).host]);
});

test('the actions are reachable by keyboard, skip link first', async ({ page }) => {
    await page.setViewportSize({ width: 1366, height: 768 });
    await page.goto('/');
    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: 'Skip to the page' })).toBeFocused();
    for (const name of ['Sign up', 'Sign in', 'Judges: try the sandbox']) {
        await expect(page.getByRole('link', { name }).first()).toBeVisible();
    }
    await page.getByRole('link', { name: 'Sign up' }).click();
    await expect(page).toHaveURL(/sign-up/);
});

test('the order comes first, then the rule, the farm gate and the package line; no other app is named or linked', async ({ page }) => {
    await page.goto('/');
    const order = await page.evaluate(() => ['order', 'rule', 'gate', 'package'].map((id) => document.getElementById(id)!.getBoundingClientRect().top));
    expect(order[0]).toBeLessThan(order[1]);
    expect(order[1]).toBeLessThan(order[2]);
    expect(order[2]).toBeLessThan(order[3]);
    await expect(page.locator('#package').getByRole('link')).toHaveCount(0);
    await expect(page.locator('a', { hasText: 'WaybillSafe' })).toHaveCount(0);
    // The hero is the product: the thread and the approval card are in the first screen at 1366 wide, no cards grid follows.
    await page.setViewportSize({ width: 1366, height: 768 });
    await expect(page.locator('#order .ir-thread')).toBeVisible();
    await expect(page.locator('#order .ir-approve')).toContainText('Approve this exact order');
    await expect(page.locator('.ir-m-card, article')).toHaveCount(0);
});

// Dark, from the system setting with no stored choice (docs/ui/screens.md "Dark mode"): axe AA clean and no horizontal scroll.
test.describe('system dark', () => {
    test.use({ colorScheme: 'dark' });

    test('the InputRun landing is drawn dark and passes the UI checks at 390px, 360px and 1366px', async ({ page }) => {
        await page.goto('/');
        expect(await page.evaluate(() => getComputedStyle(document.documentElement).colorScheme)).toBe('dark');
        await page.waitForTimeout(1200);
        const findings: Finding[] = [];
        for (const [w, h] of [[390, 844], [360, 800], [1366, 768]] as const) findings.push(...(await checkScreen(page, app, 'M0-landing-dark', w, h)));
        expect(report(findings), report(findings)).toBe('');
    });
});

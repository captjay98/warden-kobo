import { expect, test, type Page } from '@playwright/test';
import { apps } from '../playwright.config';
import { signUp as judgeSignUp } from '../support/app';
import { checkScreen, type Finding } from '../support/ui';
import { DESKTOP, desktopLayout } from '../support/ui-input-run';

// Dark theme for InputRun (18A.1 fix, docs/ui/screens.md "Dark mode"): the system setting turns it on with no stored choice,
// every screen passes axe AA with zero violations and has no horizontal scroll at 390px, and the manual System / Light / Dark
// toggle is remembered across a reload. Findings are collected and reported together; the test fails if there are any.

const app = 'input-run';
const stamp = Date.now() % 100_000_000;
const password = 'password-one-e2e';
const theme = (page: Page) => page.evaluate(() => getComputedStyle(document.documentElement).colorScheme);

async function check(page: Page, screen: string, into: Finding[]) {
    await page.waitForLoadState('load');
    expect(await theme(page), `${screen} is drawn dark`).toBe('dark');
    into.push(...(await checkScreen(page, app, `dark-${screen}`, 390)));
    // The desktop layout (1440x900) is drawn dark too: axe AA, no horizontal scroll, full-width shell, wide content column.
    into.push(...(await checkScreen(page, app, `dark-${screen}`, DESKTOP.width, DESKTOP.height)));
    into.push(...(await desktopLayout(page, `dark-${screen}`, { primary: !['landing', 'console'].includes(screen) })));
    await page.setViewportSize({ width: 390, height: 844 });
}

const report = (findings: Finding[]) => findings.map((f) => `${f.screen}@${f.width} ${f.kind}: ${f.detail}`).join('\n');

test.describe('system dark', () => {
    test.use({ colorScheme: 'dark' });

    test('public and judge screens: axe AA clean, no horizontal scroll', async ({ page }) => {
        const findings: Finding[] = [];
        for (const [screen, path] of [['landing', '/'], ['sign-in', '/sign-in'], ['sign-up', '/sign-up'], ['judge-signup', '/judge/signup']] as const) {
            await page.goto(path);
            await check(page, screen, findings);
        }
        await judgeSignUp(page);
        await page.waitForURL(/console/);
        await check(page, 'console', findings);
        await page.goto('/chat');
        await check(page, 'chat', findings);
        await page.getByLabel('What do you need?').fill('10 bags of layer feed under ₦190,000');
        await page.getByRole('button', { name: 'Ask the agent' }).click();
        await page.getByRole('link', { name: 'Open the order' }).last().click();
        await expect(page.getByRole('button', { name: 'Approve this exact order' })).toBeVisible();
        await check(page, 'order-approval', findings);
        expect(report(findings), report(findings)).toBe('');
    });

    test('member screens: sign-up, verify, orders, inbox, profile', async ({ page }) => {
        const findings: Finding[] = [];
        const number = `080${String(stamp).padStart(8, '0')}`;
        await page.goto('/sign-up');
        await page.getByLabel('Your name').fill(`Dark Farmer ${stamp}`);
        await page.getByLabel('Phone number').fill(number);
        await page.getByLabel(/^Password/).fill(password);
        await page.getByRole('button', { name: 'Sign up' }).click();
        await page.waitForURL(/verify-phone/);
        await check(page, 'verify-phone', findings);
        await page.goto('/inbox');
        const code = /(\d{6})/.exec(await page.locator('.wk-inbox__body').first().innerText())?.[1];
        expect(code, 'a verification code is in the inbox').toBeTruthy();
        await check(page, 'inbox', findings);
        await page.goto('/verify-phone');
        await page.getByLabel('6-digit code').fill(code!);
        await page.getByRole('button', { name: 'Verify' }).click();
        await page.waitForURL(/\/orders/);
        await check(page, 'my-orders', findings);
        for (const [screen, path] of [['profile', '/profile'], ['my-drivers', '/drivers']] as const) {
            await page.goto(path);
            await check(page, screen, findings);
        }
        expect(report(findings), report(findings)).toBe('');
    });
});

test('with no stored choice the page follows the system setting, in both directions', async ({ browser }) => {
    for (const scheme of ['dark', 'light'] as const) {
        const context = await browser.newContext({ baseURL: `http://127.0.0.1:${apps['input-run'].port}`, colorScheme: scheme });
        const page = await context.newPage();
        await page.goto('/');
        expect(await theme(page)).toBe(scheme);
        expect(await page.evaluate(() => document.documentElement.hasAttribute('data-theme'))).toBe(false);
        await context.close();
    }
});

test('the toggle cycles System, Light, Dark, is remembered across a reload, and wins over the system setting', async ({ browser }) => {
    const context = await browser.newContext({ baseURL: `http://127.0.0.1:${apps['input-run'].port}`, colorScheme: 'dark', viewport: { width: 390, height: 844 } });
    const page = await context.newPage();
    await page.goto('/');
    const toggle = () => page.locator('[data-ir-theme-toggle]').first();
    await expect(toggle()).toHaveAttribute('aria-label', 'Theme: system. Switch to light');
    await expect(toggle()).toHaveAttribute('title', 'Theme: system. Switch to light');
    const box = (await toggle().boundingBox())!;
    expect(box.height).toBeGreaterThanOrEqual(44);
    expect(box.width).toBeGreaterThanOrEqual(44);
    await expect(toggle()).toHaveText('');

    await toggle().click();
    await expect(toggle()).toHaveAttribute('aria-label', 'Theme: light. Switch to dark');
    expect(await theme(page)).toBe('light');
    await page.reload();
    expect(await theme(page)).toBe('light');
    await expect(toggle()).toHaveAttribute('aria-label', 'Theme: light. Switch to dark');
    await page.goto('/sign-in');
    expect(await theme(page)).toBe('light');

    await toggle().click();
    await expect(toggle()).toHaveAttribute('aria-label', 'Theme: dark. Switch to system');
    await page.reload();
    expect(await theme(page)).toBe('dark');

    await toggle().click();
    await expect(toggle()).toHaveAttribute('aria-label', 'Theme: system. Switch to light');
    await page.reload();
    expect(await page.evaluate(() => localStorage.getItem('ir-theme'))).toBeNull();
    await context.close();
});

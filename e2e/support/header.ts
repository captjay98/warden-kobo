import { expect, test, type Page } from '@playwright/test';
import { mkdirSync } from 'node:fs';
import type { AppName } from './app';
import { shotsDir } from './ui';

// Site header v3 (docs/ui/screens.md H1 to H4): logo left, nav centred, actions right; below 900px a page with a nav has the primary
// action and a Menu button whose full-screen panel holds the nav and Sign in. Esc and a link close it; focus moves in and back.

type Box = { left: number; right: number; mid: number };
const box = async (page: Page, selector: string): Promise<Box> => page.locator(selector).first().evaluate((e) => {
    const r = e.getBoundingClientRect();
    return { left: r.left, right: r.right, mid: (r.left + r.right) / 2 };
});

export function headerSpec(app: AppName, p: 'wb' | 'ir', shots: boolean, rob: string) {
    test(`${app}: the landing header is logo left, nav centred, actions right at 1440 and 1024`, async ({ page }) => {
        for (const w of [1440, 1024, 900]) {
            await page.setViewportSize({ width: w, height: 900 });
            await page.goto('/');
            const header = page.locator('header').first();
            const wrap = await box(page, `header .${p}-hd__row`);
            const brand = await box(page, `header .${p}-bar__brand`);
            const nav = await box(page, `header .${p}-hd__nav`);
            const actions = await box(page, `header .${p}-hd__actions`);
            const pad = await page.locator(`header .${p}-hd__row`).first().evaluate((e) => parseFloat(getComputedStyle(e).paddingLeft));
            expect(Math.abs(brand.left - (wrap.left + pad)), `logo on the left edge at ${w}`).toBeLessThanOrEqual(1);
            expect(Math.abs(actions.right - (wrap.right - pad)), `actions on the right edge at ${w}`).toBeLessThanOrEqual(1);
            const centre = await page.evaluate(() => document.documentElement.clientWidth / 2);
            expect(Math.abs(nav.mid - centre), `nav centred at ${w}`).toBeLessThanOrEqual(2);
            await expect(header.getByRole('navigation', { name: 'Main' })).toBeVisible();
            await expect(header.getByRole('link', { name: 'Sign in' })).toBeVisible();
            await expect(header.getByRole('link', { name: 'Sign up' })).toBeVisible();
            await expect(page.getByRole('button', { name: 'Menu', exact: true })).toBeHidden();
            if (shots && w === 1440) await shoot(page, app, 1440);
        }
    });

    test(`${app}: below 900px the landing header shows Sign up and Menu; the panel opens, traps focus, and closes on Esc and on a link`, async ({ page }) => {
        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto('/');
        const header = page.locator('header').first();
        const menu = page.getByRole('button', { name: 'Menu', exact: true });
        await expect(header.getByRole('navigation', { name: 'Main' })).toBeHidden();
        await expect(header.getByRole('link', { name: 'Sign up' })).toBeVisible();
        await expect(menu).toBeVisible();
        await expect(menu).toHaveAttribute('aria-expanded', 'false');
        const brand = await box(page, `header .${p}-bar__brand`);
        const actions = await box(page, `header .${p}-hd__actions`);
        expect(brand.left).toBeLessThan(40);
        expect(actions.right, 'Sign up and Menu (and InputRun\'s toggle) sit on the right').toBeGreaterThan(390 - 40);
        if (shots) await shoot(page, app, 390);

        await menu.click();
        await expect(menu).toHaveAttribute('aria-expanded', 'true');
        const panel = page.locator('#wk-site-menu');
        await expect(panel).toBeVisible();
        await page.waitForTimeout(260); // the panel slides in over 200 ms (wk-motion.css)
        const size = await panel.evaluate((e) => { const r = e.getBoundingClientRect(); return { w: r.width, h: r.height, top: r.top }; });
        expect(size, 'the panel fills the screen').toEqual({ w: 390, h: 844, top: 0 });
        expect(await page.evaluate(() => !!document.activeElement?.closest('#wk-site-menu')), 'focus moved into the panel').toBe(true);
        await expect(panel.getByRole('link', { name: 'Sign in' })).toBeVisible();
        for (let i = 0; i < 12; i++) {
            await page.keyboard.press('Tab');
            expect(await page.evaluate(() => !!document.activeElement?.closest('#wk-site-menu')), 'Tab stays in the panel').toBe(true);
        }
        if (shots) await shoot(page, app, 390, 'open');
        await page.keyboard.press('Escape');
        await expect(panel).toBeHidden();
        await expect(menu).toHaveAttribute('aria-expanded', 'false');
        await expect(menu).toBeFocused();

        await menu.click();
        await panel.getByRole('link', { name: 'Try to rob it' }).click();
        await expect(panel).toBeHidden();
        await expect(menu).toHaveAttribute('aria-expanded', 'false');
        await expect(page).toHaveURL(new RegExp(`${rob}$`));

        await menu.click();
        await panel.getByRole('button', { name: 'Close menu' }).click();
        await expect(panel).toBeHidden();
        await expect(menu).toBeFocused();
    });

    test(`${app}: a page with no nav keeps logo left and Sign in, Sign up right at 1440 and 360, with no Menu`, async ({ page }) => {
        for (const [w, h] of [[1440, 900], [360, 800]] as const) {
            await page.setViewportSize({ width: w, height: h });
            await page.goto('/sign-in');
            const header = page.locator('header').first();
            const row = await header.evaluate((e) => { const r = e.getBoundingClientRect(); const s = getComputedStyle(e); return { left: r.left + parseFloat(s.paddingLeft), right: r.right - parseFloat(s.paddingRight) }; });
            const brand = await box(page, `header .${p}-bar__brand`);
            const actions = await box(page, `header .${p}-hd__actions`);
            expect(Math.abs(brand.left - row.left), `logo left at ${w}`).toBeLessThanOrEqual(1);
            expect(Math.abs(actions.right - row.right), `actions right at ${w}`).toBeLessThanOrEqual(1);
            const signin = await box(page, 'header .wk-auth-links a:first-child');
            expect(signin.left - brand.right, `Sign in is not beside the logo at ${w}`).toBeGreaterThan(w > 900 ? 600 : 8);
            await expect(header.getByRole('link', { name: 'Sign in' })).toBeVisible();
            await expect(header.getByRole('link', { name: 'Sign up' })).toBeVisible();
            await expect(page.getByRole('button', { name: 'Menu', exact: true })).toHaveCount(0);
            expect(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth), `no sideways scroll at ${w}`).toBeLessThanOrEqual(0);
        }
    });
}

async function shoot(page: Page, app: AppName, width: number, suffix = '') {
    mkdirSync(shotsDir(app), { recursive: true });
    await page.evaluate(() => window.scrollTo(0, 0));
    await page.waitForTimeout(700); // the hero's one entrance has finished
    await page.screenshot({ path: `${shotsDir(app)}/header-v3-${width}${suffix ? '-' + suffix : ''}.png` });
}

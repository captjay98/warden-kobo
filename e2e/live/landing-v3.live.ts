import { expect, test, type Page } from '@playwright/test';
import { resolve } from 'node:path';

// Post-deploy check of landing v3 and header v3 (21 Nov 2026) on a LIVE app. WK_LIVE_URL and WK_LIVE_APP (waybill-safe | input-run)
// come from the environment; the landing is public, so no secret is read. WaybillSafe also saves the hero at each width.
const app = process.env.WK_LIVE_APP ?? 'waybill-safe';
const p = app === 'input-run' ? 'ir' : 'wb';
const out = (k: string, v: unknown) => console.log(`LIVE ${app} ${k}: ${typeof v === 'string' ? v : JSON.stringify(v)}`);
const widths: [number, number][] = [[1440, 900], [390, 844]];

async function scrollThrough(page: Page): Promise<void> {
    // The shorter landing (21 Nov) puts the product screenshots behind a closed <details> on a phone; open them so every image is fetched and checked.
    await page.evaluate(() => document.querySelectorAll('details:not([open])').forEach((d) => d.setAttribute('open', '')));
    for (let i = 0; i < 80; i++) {
        const done = await page.evaluate(() => {
            window.scrollBy(0, Math.round(window.innerHeight * 0.8));
            return window.scrollY + window.innerHeight >= document.documentElement.scrollHeight - 2;
        });
        await page.waitForTimeout(250);
        if (done) break;
    }
    await page.waitForFunction(() => Array.from(document.images).every((i) => i.complete), null, { timeout: 30_000 });
}

for (const [w, h] of widths) {
    test(`${app} landing v3 at ${w}: every image decodes, header layout`, async ({ page }) => {
        await page.setViewportSize({ width: w, height: h });
        const failed: string[] = [];
        page.on('response', (r) => { if (r.status() >= 400) failed.push(`${r.status()} ${new URL(r.url()).pathname}`); });
        const res = await page.goto('/', { waitUntil: 'load' });
        expect(res?.status()).toBe(200);
        out(`h1-${w}`, (await page.locator('h1').first().innerText()).trim());

        // Header v3: logo left, nav centre, actions right at desktop; a Menu button (nav hidden) below 900px.
        const header = page.locator(`header.${p}-hd`).first();
        const row = header.locator(`.${p}-hd__row`).first();
        const brand = row.locator(`.${p}-bar__brand`).first();
        const nav = row.locator(`.${p}-hd__nav`).first();
        const actions = row.locator(`.${p}-hd__actions`).first();
        const menu = row.locator(`.${p}-hd__menu`).first();
        await expect(brand).toBeVisible();
        await expect(actions).toBeVisible();
        const rb = (await row.boundingBox())!;
        const bb = (await brand.boundingBox())!;
        const ab = (await actions.boundingBox())!;
        if (w >= 900) {
            await expect(nav).toBeVisible();
            await expect(menu).toBeHidden();
            const nb = (await nav.boundingBox())!;
            const navCentre = nb.x + nb.width / 2;
            const rowCentre = rb.x + rb.width / 2;
            out(`header-${w}`, { brandLeft: Math.round(bb.x - rb.x), navCentreOffset: Math.round(navCentre - rowCentre), actionsRightGap: Math.round(rb.x + rb.width - (ab.x + ab.width)) });
            expect(bb.x + bb.width).toBeLessThanOrEqual(nb.x);
            expect(nb.x + nb.width).toBeLessThanOrEqual(ab.x);
            expect(Math.abs(bb.x - rb.x)).toBeLessThanOrEqual(2);
            expect(Math.abs(navCentre - rowCentre)).toBeLessThanOrEqual(2);
            expect(Math.abs(rb.x + rb.width - (ab.x + ab.width))).toBeLessThanOrEqual(2);
        } else {
            await expect(menu).toBeVisible();
            await expect(nav).toBeHidden();
            await menu.click();
            const panel = page.locator('#wk-site-menu');
            await expect(panel).toBeVisible();
            out(`menu-${w}`, { opened: true, links: await panel.locator('nav a').count() });
            await panel.locator('[data-wk-menu-close]').click();
            await expect(panel).toBeHidden();
            expect(bb.x).toBeLessThan(ab.x);
        }

        if (app === 'waybill-safe') {
            await page.waitForFunction(() => Array.from(document.images).filter((i) => i.getBoundingClientRect().top < window.innerHeight).every((i) => i.complete && i.naturalWidth > 0), null, { timeout: 30_000 });
            await page.screenshot({ path: resolve(process.cwd(), `../docs/ui/shots/waybill-safe/landing-v3-live-hero-${w}.png`) });
        }

        await scrollThrough(page);
        const imgs = await page.evaluate(() => Array.from(document.images).map((i) => ({ src: new URL(i.currentSrc || i.src, location.href).pathname, w: i.naturalWidth })));
        const broken = imgs.filter((i) => i.w === 0);
        out(`images-${w}`, { count: imgs.length, unique: new Set(imgs.map((i) => i.src)).size, broken });
        out(`failed-responses-${w}`, failed);
        out(`horizontal-overflow-${w}`, await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth));
        // Shorter landing (21 Nov): WaybillSafe shows 5 images, InputRun 6 (v4 had 10 and 9). Assert the count and that none is broken.
        expect(imgs.length).toBeGreaterThanOrEqual(app === 'waybill-safe' ? 5 : 6);
        expect(broken).toEqual([]);
    });
}

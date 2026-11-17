import AxeBuilder from '@axe-core/playwright';
import { expect, type Page } from '@playwright/test';
import { mkdirSync } from 'node:fs';
import { gateChecks, shotsDir, type Finding } from './ui';

const DRAWERS: Array<[string | RegExp, string]> = [
    ['SMS inbox', 'sms'], ['Time Machine', 'time'], ['Connect your own AI', 'connect'], [/^AI activity/, 'activity'], ['Break It', 'breakit'],
];

async function axe(page: Page, screen: string, width: number, into: Finding[]) {
    const r = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
    for (const v of r.violations) into.push({ screen, width, kind: 'axe', detail: `${v.id} (${v.nodes.length}): ${v.help} — ${v.nodes[0]?.target.join(' ')}` });
}

/**
 * Gate 12A.4 (R19.3, R19.10, R19.11, R16.2, R16.12): the console with a funded deal, at 1366x768 and 360x800.
 * Axe with every role tab selected and with every drawer open; a keyboard-only pass; no main scroll at 1366x768;
 * no horizontal scroll at 360; no third-party request. Screenshots: C1-gate-<role>-1366 and C1-gate-drawer-<id>-<w>.
 */
export async function consoleGate(page: Page, app: string): Promise<Finding[]> {
    const found: Finding[] = [];
    const foreign = new Set<string>();
    page.on('request', (r) => { const u = new URL(r.url()); if (u.protocol.startsWith('http') && u.host !== new URL(page.url() || 'http://x').host && !u.host.startsWith('127.0.0.1')) foreign.add(u.host); });
    mkdirSync(shotsDir(app), { recursive: true });
    for (const [w, h] of [[1366, 768], [360, 800]] as const) {
        await page.setViewportSize({ width: w, height: h });
        await page.goto('/console');
        await expect(page.getByText('Warden inspector')).toBeVisible();
        await page.waitForLoadState('networkidle');
        const tabs = page.getByRole('tab');
        const n = await tabs.count();
        for (let i = 0; i < n; i++) {
            const name = (await tabs.nth(i).innerText()).trim();
            await tabs.nth(i).click();
            await expect(tabs.nth(i)).toHaveAttribute('aria-selected', 'true');
            await page.waitForLoadState('networkidle');
            const screen = `C1-gate-${name.replace(/\W+/g, '-')}`;
            await axe(page, screen, w, found);
            const m = await page.evaluate(() => ({ y: document.documentElement.scrollHeight - window.innerHeight, x: document.documentElement.scrollWidth - window.innerWidth }));
            if (w === 1366 && m.y > 0) found.push({ screen, width: w, kind: 'main-scroll', detail: `${m.y}px of page scroll at 1366x768` });
            if (m.x > 0) found.push({ screen, width: w, kind: 'overflow', detail: `${m.x}px of horizontal scroll` });
            await page.screenshot({ path: `${shotsDir(app)}/${screen}-${w}.png`, fullPage: w !== 1366 });
        }
        for (const [button, id] of DRAWERS) {
            const b = page.locator('#wk-drawer-bar').getByRole('button', { name: button });
            if (!(await b.count())) { found.push({ screen: 'C1', width: w, kind: 'missing', detail: `no ${id} drawer button` }); continue; }
            await b.click();
            await expect(page.locator(`#wk-drawer-${id}`)).toBeVisible();
            await page.waitForLoadState('networkidle');
            const screen = `C1-gate-drawer-${id}`;
            await axe(page, screen, w, found);
            const m = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
            if (m > 0) found.push({ screen, width: w, kind: 'overflow', detail: `${m}px of horizontal scroll` });
            await page.screenshot({ path: `${shotsDir(app)}/${screen}-${w}.png`, fullPage: w !== 1366 });
            await b.click();
            await expect(page.locator(`#wk-drawer-${id}`)).toBeHidden();
        }
        // Keyboard-only pass with the Time Machine drawer open (its +24h/+48h/+72h buttons are actions too).
        await page.locator('#wk-drawer-bar').getByRole('button', { name: 'Time Machine' }).click();
        const k = await gateChecks(page, app, `C1-gate-keyboard-${w}`, w);
        found.push(...k);
        await page.locator('#wk-drawer-bar').getByRole('button', { name: 'Time Machine' }).click();
    }
    for (const h of foreign) found.push({ screen: 'C1', width: 0, kind: 'third-party', detail: h });
    return found;
}

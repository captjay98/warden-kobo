import { expect, test, type Locator, type Page } from '@playwright/test';
import { mkdirSync } from 'node:fs';
import { shotsDir } from './ui';

export type Box = { x: number; y: number; width: number; height: number };

export const intersects = (a: Box, b: Box) => a.x < b.x + b.width && b.x < a.x + a.width && a.y < b.y + b.height && b.y < a.y + a.height;

const DRAWERS: Array<{ button: string | RegExp; id: string }> = [
    { button: 'SMS inbox', id: 'wk-drawer-sms' },
    { button: 'Time Machine', id: 'wk-drawer-time' },
    { button: 'Connect your own AI', id: 'wk-drawer-connect' },
    { button: /^AI activity/, id: 'wk-drawer-activity' },
    { button: 'Break It', id: 'wk-drawer-breakit' },
];

async function box(l: Locator): Promise<Box> {
    const b = await l.boundingBox();
    expect(b, 'element has a box').not.toBeNull();
    return b!;
}

/**
 * With each drawer open the drawer and its bar must not cover the role tabs, Deal state or Ledger tape cards, and the ledger
 * tape must show its last row or scroll inside its own panel (design 12). Returns nothing; asserts with a message per drawer.
 */
export async function assertDrawersDoNotCover(page: Page, label: string) {
    await page.goto('/console');
    await expect(page.getByText('Warden inspector')).toBeVisible();
    await page.waitForLoadState('networkidle');
    // with no drawer open the Ledger tape card must end above the footer (not cut off by the page edge)
    const wide = (page.viewportSize()?.width ?? 0) >= 768;
    if (wide) {
        const l = await box(page.locator('#wk-ledger-tape'));
        const f = await box(page.locator('footer'));
        const vh = page.viewportSize()!.height;
        const bar = await box(page.locator('#wk-drawer-bar'));
        expect(l.y + l.height, `${label}: Ledger tape card runs under the footer`).toBeLessThanOrEqual(f.y + 1);
        expect(l.y + l.height, `${label}: Ledger tape card is cut off by the bottom of the window`).toBeLessThanOrEqual(vh + 1);
        expect(bar.y + bar.height, `${label}: drawer bar is pushed off the window`).toBeLessThanOrEqual(vh + 1);
    }
    for (const d of DRAWERS) {
        const opener = page.locator('#wk-drawer-bar').getByRole('button', { name: d.button });
        if ((await opener.count()) === 0) continue;
        await opener.click();
        const drawer = page.locator(`#${d.id}`);
        await expect(drawer).toBeVisible();
        await page.waitForTimeout(150);
        const covering = [await box(page.locator('#wk-drawer-bar')), await box(drawer)];
        const cards = {
            'role tabs': await box(page.locator('.wk-console__tabs')),
            'Deal state': await box(page.locator('#wk-deal-state')),
            'Ledger tape': await box(page.locator('#wk-ledger-tape')),
        };
        for (const [name, c] of Object.entries(cards)) {
            for (const [i, cov] of covering.entries()) {
                expect(intersects(cov, c), `${label}: ${i === 0 ? 'drawer bar' : d.id} covers ${name} (${JSON.stringify(cov)} vs ${JSON.stringify(c)})`).toBe(false);
            }
        }
        // the ledger tape card keeps a usable height, and its last row is visible or reachable by scrolling inside the panel
        const ledger = page.locator('#wk-ledger-tape');
        // In-app review 2: the tape rows sit behind a closed disclosure; open it, then the rows must be reachable there.
        await ledger.evaluate((el) => { const d = el.querySelector('details'); if (d) d.open = true; });
        const last = ledger.locator('tbody tr, li').last();
        if ((await last.count()) > 0) {
            const reach = await ledger.evaluate((el) => {
                const panel = el as HTMLElement;
                const row = panel.querySelector('tbody tr:last-child, li:last-child') as HTMLElement | null;
                if (!row) return { ok: true, why: 'no rows' };
                const scrolls = panel.scrollHeight > panel.clientHeight + 1 && getComputedStyle(panel).overflowY !== 'visible';
                const p = panel.getBoundingClientRect(); const r = row.getBoundingClientRect();
                const inside = r.bottom <= p.bottom + 1 && r.top >= p.top - 1;
                return { ok: inside || scrolls, why: `inside=${inside} scrolls=${scrolls}` };
            });
            expect(reach.ok, `${label}: last ledger row neither visible nor scrollable inside its panel (${reach.why})`).toBe(true);
        }
        if (d.id === 'wk-drawer-breakit') {
            const app = test.info().project.name;
            mkdirSync(shotsDir(app), { recursive: true });
            await page.screenshot({ path: `${shotsDir(app)}/C1-console-drawer-open-${page.viewportSize()!.width}.png`, fullPage: true });
        }
        await opener.click(); // close again
        await expect(drawer).toBeHidden();
    }
}

import { expect, test } from '@playwright/test';
import { mcp, signUp, tokenFor } from '../support/app';
import { shotsDir } from '../support/ui';
import { mkdirSync } from 'node:fs';
import { assertConsoleCardsReadable, assertConsoleFirstScreen, assertConsoleMiddleBand } from '../support/console-fit';

// 12.1 to 12.3 (R16.2, R16.12): the console at 1366x768 has no main scroll; at 360px it is one column with no
// horizontal scroll and 44px targets.
const app = 'input-run';

test('console layout at 1366x768 and 360px', async ({ page }) => {
    const judge = await signUp(page);
    await page.waitForLoadState('networkidle');
    const ai = mcp(app, tokenFor(app, judge));
    const kano = (await ai.call('search_catalog', { query: 'layer feed' })).data.items.find((i: any) => i.mill === 'Kano Feed Mill');
    const d = (await ai.call('draft_order', { lines: [{ catalog_item_id: kano.catalog_item_id, qty: 10 }], delivery_option: 'standard' })).data;
    await page.goto(d.approval_link);
    await page.getByRole('button', { name: 'Approve this exact order' }).click();
    await expect(page.getByRole('heading', { name: /is held/ })).toBeVisible();

    mkdirSync(shotsDir(app), { recursive: true });
    await page.setViewportSize({ width: 1366, height: 768 });
    await page.goto('/console');
    await expect(page.getByText('Warden inspector')).toBeVisible();
    await page.waitForLoadState('networkidle');
    await page.screenshot({ path: `${shotsDir(app)}/C1-console-1366.png` });
    const wide = await page.evaluate(() => ({ scroll: document.documentElement.scrollHeight - window.innerHeight, x: document.documentElement.scrollWidth - window.innerWidth }));
    expect(wide.scroll, 'the main layout must not scroll at 1366x768').toBeLessThanOrEqual(0);
    expect(wide.x).toBeLessThanOrEqual(0);
    await assertConsoleCardsReadable(page); await assertConsoleFirstScreen(page); await assertConsoleMiddleBand(page);

    await page.setViewportSize({ width: 360, height: 800 });
    await page.waitForTimeout(300);
    await page.screenshot({ path: `${shotsDir(app)}/C1-console-360.png`, fullPage: true });
    const narrow = await page.evaluate(() => {
        const small: string[] = [];
        document.querySelectorAll<HTMLElement>('a[href], button, select, input:not([type=hidden])').forEach((el) => {
            const label = el.closest('label');
            const r = (label ?? el).getBoundingClientRect(); // a labelled checkbox counts by its label
            if (r.width === 0 || r.height === 0) return;
            if (r.height < 44 || r.width < 44) small.push(`${el.tagName} "${(el.textContent ?? '').trim().slice(0, 24)}" ${Math.round(r.width)}x${Math.round(r.height)}`);
        });
        const order = ['wk-role-view', 'wk-deal-state', 'wk-inspector', 'wk-ledger-tape'].map((id) => document.getElementById(id)!.getBoundingClientRect().top);
        return { x: document.documentElement.scrollWidth - window.innerWidth, small, stacked: order.every((v, i) => i === 0 || v >= order[i - 1]) };
    });
    expect(narrow.x, 'no horizontal scroll at 360px').toBeLessThanOrEqual(0);
    expect(narrow.stacked).toBe(true);
    expect(narrow.small, narrow.small.join('\n')).toEqual([]);
});

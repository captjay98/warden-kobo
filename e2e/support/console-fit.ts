import { expect, type Page } from '@playwright/test';

/**
 * Gate 12A.4 (review finding, 17 Nov 2026): on a judge's first screen at 1366x768, with no drawer open, the side cards must
 * not cut a line of text in half. The Deal state card shows all of its state, total and deadline lines; the inspector shows
 * its verdict and the payload hash line whole. A card may still scroll for more (the timeline, the tape), but never mid-line.
 */
export async function assertConsoleCardsReadable(page: Page) {
    const r = await page.evaluate(() => {
        const cut = (card: Element, sel: string) => [...card.querySelectorAll(sel)].filter((el) => el.getClientRects().length > 0).map((el) => { // a hash behind "Show hash" is not on screen, so it is skipped
            const b = el.getBoundingClientRect(); const c = card.getBoundingClientRect();
            return { text: (el.textContent ?? '').trim().slice(0, 40), whole: b.top >= c.top - 1 && b.bottom <= c.bottom + 1 };
        });
        const state = document.getElementById('wk-deal-state')!;
        const insp = document.getElementById('wk-inspector')!;
        return {
            state: cut(state, ':scope > p'),
            inspector: cut(insp, 'h2, .wk-inspector__origin, .wk-inspector__verdict, .wk-inspector__hashes dt, .wk-inspector__hashes dd').slice(0, 5),
        };
    });
    for (const l of [...r.state, ...r.inspector]) expect(l.whole, `"${l.text}" is cut by its card at 1366x768`).toBe(true);
}

/**
 * Gate 12A.4 follow-up: a judge's first screen at 1366x768, no drawer open, for every role tab. (a) No line of text is cut by the edge
 * of the card or pane that holds it (a card shows whole lines, or the line is wholly scrolled out of view). (b) All inspector check
 * pills are inside the viewport and inside the inspector card. (c) The role's primary action button (the last pane button that is not
 * a secondary one) is inside the viewport and inside the role pane, so no scrolling is needed to reach it.
 */
export async function assertConsoleFirstScreen(page: Page, size: { width: number; height: number; fitsOneScreen: boolean } = { width: 1366, height: 768, fitsOneScreen: true }) {
    await page.setViewportSize({ width: size.width, height: size.height });
    await page.waitForLoadState('networkidle');
    const tabs = await page.getByRole('tab').allInnerTexts();
    expect(tabs.length).toBeGreaterThan(0);
    for (const t of tabs) {
        await page.getByRole('tab', { name: t, exact: true }).click();
        await page.waitForFunction((name) => document.querySelector('.wk-console__tab[aria-selected="true"]')?.textContent?.trim() === name, t);
        await page.waitForTimeout(700);
        const r = await page.evaluate((fits) => {
            const out = { clipped: [] as string[], pills: [] as string[], primary: null as null | { label: string; inView: boolean; inPane: boolean }, pillCount: 0 };
            const scroller = (el: Element | null) => {
                for (let p = el; p && p !== document.body; p = p.parentElement) {
                    const o = getComputedStyle(p);
                    if (/(auto|scroll|hidden)/.test(o.overflowY)) return p;
                }
                return null;
            };
            for (const root of ['.wk-console__role', '#wk-deal-state', '#wk-inspector', '#wk-ledger-tape']) {
                const host = document.querySelector(root)!;
                const walker = document.createTreeWalker(host, NodeFilter.SHOW_TEXT);
                for (let n = walker.nextNode(); n; n = walker.nextNode()) {
                    if (!(n.textContent ?? '').trim()) continue;
                    const el = n.parentElement!;
                    if (el.closest('[hidden], [x-cloak]') || getComputedStyle(el).visibility === 'hidden' || el.closest('.sr-only')) continue;
                    if (el.closest('details:not([open])') && !el.closest('summary')) continue;   // a closed disclosure shows only its summary (in-app review 2: the ledger tape)
                    const box = scroller(el)?.getBoundingClientRect();
                    if (!box) continue;
                    const range = document.createRange(); range.selectNodeContents(n);
                    for (const b of range.getClientRects()) {
                        if (b.height === 0) continue;
                        const cutTop = b.top < box.top - 1 && b.bottom > box.top + 1;
                        const cutBottom = b.bottom > box.bottom + 1 && b.top < box.bottom - 1;
                        const cutLeft = b.left < box.left - 1 && b.right > box.left + 1;
                        const cutRight = b.right > box.right + 1 && b.left < box.right - 1;
                        if (cutTop || cutBottom || cutLeft || cutRight) { out.clipped.push(`${root}: "${(n.textContent ?? '').trim().slice(0, 40)}"`); break; }
                    }
                }
            }
            for (const q of ['.wk-console__role', '.wk-console__tabs', '.wk-console__pane']) {
                const e = document.querySelector(q)!;
                if (e.scrollWidth > e.clientWidth + 1) out.clipped.push(`${q}: content is wider than its box (${e.scrollWidth} > ${e.clientWidth})`);
            }
            const insp = document.getElementById('wk-inspector')!.getBoundingClientRect();
            const pills = [...document.querySelectorAll('#wk-inspector .wk-inspector__checks li')];
            out.pillCount = pills.length;
            for (const li of pills) {
                const b = li.getBoundingClientRect();
                if (!((!fits || (b.top >= 0 && b.bottom <= window.innerHeight)) && b.top >= insp.top - 1 && b.bottom <= insp.bottom + 1)) out.pills.push((li.textContent ?? '').trim().slice(0, 40));
            }
            const pane = document.querySelector('.wk-console__role')!.getBoundingClientRect();
            const buttons = [...document.querySelectorAll<HTMLElement>('.wk-console__pane button')].filter((b) => !/--secondary/.test(b.className) && b.getBoundingClientRect().height > 0);
            const btn = buttons[buttons.length - 1];
            if (btn) {
                const b = btn.getBoundingClientRect();
                out.primary = { label: (btn.textContent ?? '').trim(), inView: b.top >= 0 && b.bottom <= window.innerHeight, inPane: b.top >= pane.top - 1 && b.bottom <= pane.bottom + 1 };
            }
            return out;
        }, size.fitsOneScreen);
        expect(r.clipped, `[${t}] a card edge cuts these lines`).toEqual([]);
        expect(r.pillCount, `[${t}] inspector shows its three check pills`).toBe(3);
        expect(r.pills, `[${t}] inspector pills outside the viewport or card`).toEqual([]);
        if (r.primary) {
            if (size.fitsOneScreen) expect(r.primary.inView, `[${t}] primary button "${r.primary.label}" is below the fold`).toBe(true);
            expect(r.primary.inPane, `[${t}] primary button "${r.primary.label}" is cut by the role pane`).toBe(true);
        }
    }
}

/**
 * Middle band (768 to 1199px wide, review 17 Nov 2026): the console flows as a normal scrolling page, so the first screen may need
 * a scroll to reach the primary action, but no card may slice a line, the inspector shows its three whole pills and the role pane
 * holds its whole form. Run at 900x850 and 1024x768.
 */
export const middleBand = [{ width: 900, height: 850, fitsOneScreen: false }, { width: 1024, height: 768, fitsOneScreen: false }];
export async function assertConsoleMiddleBand(page: Page) {
    for (const size of middleBand) await assertConsoleFirstScreen(page, size);
}

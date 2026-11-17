import { expect, type Page } from '@playwright/test';

/**
 * Gate 12A.4 (review finding, 17 Nov 2026): on a judge's first screen at 1366x768, with no drawer open, the side cards must
 * not cut a line of text in half. The Deal state card shows all of its state, total and deadline lines; the inspector shows
 * its verdict and the payload hash line whole. A card may still scroll for more (the timeline, the tape), but never mid-line.
 */
export async function assertConsoleCardsReadable(page: Page) {
    const r = await page.evaluate(() => {
        const cut = (card: Element, sel: string) => [...card.querySelectorAll(sel)].map((el) => {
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

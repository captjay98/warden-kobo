import type { Page } from '@playwright/test';
import { checkScreen, type Finding } from './ui';

// InputRun desktop checks (owner review, 20 Nov 2026: "very narrow on PC"). Kept in its own file so e2e/support/ui.ts is untouched.
// At 1440x900: the header and footer reach both edges, no primary content column is narrower than 640px, no horizontal scroll, axe AA
// zero violations (all through checkScreen), light or dark depending on the page's colour scheme; then 360px still passes.

export const DESKTOP = { width: 1440, height: 900 } as const;

export async function desktopLayout(page: Page, screen: string, opts: { primary: boolean } = { primary: true }): Promise<Finding[]> {
    const found: Finding[] = [];
    const r = await page.evaluate(() => {
        const vw = window.innerWidth;
        const edge = (sel: string) => Array.from(document.querySelectorAll<HTMLElement>(sel)).filter((e) => e.getBoundingClientRect().width > 0)
            .map((e) => ({ sel, w: Math.round(e.getBoundingClientRect().width), l: Math.round(e.getBoundingClientRect().left) }));
        const primary = Array.from(document.querySelectorAll<HTMLElement>('.ir-primary')).filter((e) => e.getBoundingClientRect().width > 0)
            .map((e) => ({ name: e.className.toString().slice(0, 40), w: Math.round(e.getBoundingClientRect().width), account: e.closest('.wk-auth') !== null }));
        return { vw, header: edge('body > .ir-app > header, body > header'), footer: edge('footer'), primary, appWidth: Math.round(document.querySelector('.ir-app')?.getBoundingClientRect().width ?? vw) };
    });
    for (const h of r.header) if (h.w < r.vw - 1 || h.l !== 0) found.push({ screen, width: r.vw, kind: 'desktop-header', detail: `header is ${h.w}px wide at ${r.vw}px` });
    for (const f of r.footer) if (f.w < r.vw - 1 || f.l !== 0) found.push({ screen, width: r.vw, kind: 'desktop-footer', detail: `footer is ${f.w}px wide at ${r.vw}px` });
    if (r.appWidth < r.vw - 1) found.push({ screen, width: r.vw, kind: 'desktop-shell', detail: `the page shell is ${r.appWidth}px wide at ${r.vw}px (a phone-width column)` });
    if (opts.primary) {
        if (r.primary.length === 0) found.push({ screen, width: r.vw, kind: 'desktop-column', detail: 'no .ir-primary content column on this screen' });
        // Account v2 (21 Nov 2026): account and judge forms are one 27rem column on purpose (owner review), so their floor is 400px.
        for (const c of r.primary) { const min = c.account ? 400 : 640; if (c.w < min) found.push({ screen, width: r.vw, kind: 'desktop-column', detail: `content column ${c.name} is ${c.w}px wide (minimum ${min})` }); }
    }
    return found;
}

/** 1440x900 (screenshot, axe, overflow, targets, layout) then 360px. Pass `primary: false` for pages made of full-width sections. */
export async function desktopPass(page: Page, app: string, screen: string, into: Finding[], opts: { primary: boolean } = { primary: true }): Promise<void> {
    into.push(...(await checkScreen(page, app, screen, DESKTOP.width, DESKTOP.height)));
    into.push(...(await desktopLayout(page, screen, opts)));
    into.push(...(await checkScreen(page, app, screen, 360, 800)));
    await page.setViewportSize({ width: 390, height: 844 });
}

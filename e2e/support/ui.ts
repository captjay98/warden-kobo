import AxeBuilder from '@axe-core/playwright';
import type { Page } from '@playwright/test';
import { mkdirSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
export const shotsDir = (app: string) => resolve(here, '../../docs/ui/shots', app);

export type Finding = { screen: string; width: number; kind: string; detail: string };

/**
 * One screen, one width: save the screenshot, run axe (WCAG 2.2 AA), check there is no horizontal scroll and that every
 * visible control is at least 44px in both directions (design 18.8). Returns what it found; the caller decides.
 */
export async function checkScreen(page: Page, app: string, screen: string, width: number, height = 844): Promise<Finding[]> {
    const found: Finding[] = [];
    await page.setViewportSize({ width, height });
    await page.waitForLoadState('networkidle');
    mkdirSync(shotsDir(app), { recursive: true });
    await page.evaluate(() => window.scrollTo(0, 0)); // a sticky header is drawn where the page is scrolled to
    await page.screenshot({ path: `${shotsDir(app)}/${screen}-${width}.png`, fullPage: true });

    const axe = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
    for (const v of axe.violations) found.push({ screen, width, kind: 'axe', detail: `${v.id} (${v.nodes.length}): ${v.help}` });

    const layout = await page.evaluate(() => {
        const overflow = document.documentElement.scrollWidth - window.innerWidth;
        const small: string[] = [];
        const controls = document.querySelectorAll<HTMLElement>('a[href], button, input:not([type=hidden]), select, textarea, [role=button], summary');
        const clipped: string[] = [];
        controls.forEach((el) => {
            const r = el.getBoundingClientRect();
            const style = getComputedStyle(el);
            if (r.width === 0 || r.height === 0 || style.visibility === 'hidden' || style.display === 'none') return;
            // A control cut off by a sideways-scrolling container (a top bar that scrolls inside itself) hides from the page check.
            for (let p = el.parentElement; p && p !== document.body; p = p.parentElement) {
                const ox = getComputedStyle(p).overflowX;
                if (ox === 'auto' || ox === 'scroll' || ox === 'hidden') {
                    const b = p.getBoundingClientRect();
                    if (r.right > b.right + 1 || r.left < b.left - 1) clipped.push(`${el.tagName.toLowerCase()} "${(el.textContent ?? '').trim().slice(0, 24)}" cut off by its container`);
                    break;
                }
            }
            // An inline link inside running text is exempt (WCAG 2.5.8 inline exception); labelled checkboxes count by their label.
            const inline = el.tagName === 'A' && el.closest('p, li') && style.display === 'inline';
            const label = el.closest('label');
            const box = label ? label.getBoundingClientRect() : r;
            if (!inline && (box.height < 44 || box.width < 44)) small.push(`${el.tagName.toLowerCase()}${el.id ? '#' + el.id : ''} "${(el.textContent ?? '').trim().slice(0, 24)}" ${Math.round(box.width)}x${Math.round(box.height)}`);
        });
        // A header (app bar, landing bar) must sit on one row and show every control whole: nothing wraps, nothing is cut off.
        const header: string[] = [];
        document.querySelectorAll<HTMLElement>('header').forEach((h) => {
            const hr = h.getBoundingClientRect();
            if (hr.width === 0) return;
            const mids: number[] = [];
            h.querySelectorAll<HTMLElement>('a, button').forEach((c) => {
                const r = c.getBoundingClientRect();
                if (r.width === 0 || getComputedStyle(c).display === 'none') return;
                mids.push((r.top + r.bottom) / 2);
                if (r.right > window.innerWidth + 0.5 || r.left < -0.5) header.push(`"${(c.getAttribute('aria-label') ?? c.textContent ?? '').trim().slice(0, 24)}" is cut off by the viewport`);
            });
            if (mids.length > 0 && Math.max(...mids) - Math.min(...mids) > 20) header.push('the header wraps onto more than one row');
            if (hr.height > 80) header.push(`the header is ${Math.round(hr.height)}px tall (more than one row)`);
        });
        return { overflow, small, clipped, header };
    });
    for (const s of layout.header) found.push({ screen, width, kind: 'header', detail: s });
    if (layout.overflow > 0) found.push({ screen, width, kind: 'overflow', detail: `${layout.overflow}px of horizontal scroll` });
    for (const s of layout.small) found.push({ screen, width, kind: 'target', detail: s });
    for (const s of layout.clipped) found.push({ screen, width, kind: 'clipped', detail: s });

    // Gate checks (10A.7, 11A.7, 12A.4), once per screen at 390px.
    if (width === 390) found.push(...(await gateChecks(page, app, screen, width)));
    return found;
}

/**
 * Keyboard-only pass, no third-party request or font, and status never by colour alone. Evidence: a grayscale screenshot
 * (`<screen>-gray-390.png`) in which every status must still read from its text or icon.
 */
export async function gateChecks(page: Page, app: string, screen: string, width: number): Promise<Finding[]> {
    const found: Finding[] = [];
    const add = (kind: string, detail: string) => found.push({ screen, width, kind, detail });

    // 1. Every resource the page loaded came from its own origin (R19.9, R28.4: the app and, on the deploy, its own S3 bucket).
    const foreign = await page.evaluate(() => {
        const own = location.origin;
        return performance.getEntriesByType('resource').map((e) => e.name).filter((n) => n.startsWith('http') && !n.startsWith(own)).map((n) => new URL(n).host);
    });
    for (const h of new Set(foreign)) add('third-party', `a resource was loaded from ${h}`);
    const fonts = await page.evaluate(() => [...document.fonts].filter((f) => f.status === 'loaded').map((f) => f.family));
    const fontCss = await page.evaluate(() => [...document.styleSheets].flatMap((sh) => { try { return [...sh.cssRules].filter((r) => r instanceof CSSFontFaceRule).map((r) => (r as CSSFontFaceRule).style.getPropertyValue('src')); } catch { return []; } }));
    for (const src of fontCss) if (/https?:\/\//.test(src) && !src.includes(new URL(page.url()).host)) add('third-party-font', src.slice(0, 80));
    void fonts;

    // 2. Status is never colour alone: a status chip always has a label and an icon; nothing styled as a status is empty text.
    const chips = await page.evaluate(() => [...document.querySelectorAll<HTMLElement>('[class*="wk-status-chip"], [class*="status-chip"]')]
        .filter((el) => el.getBoundingClientRect().width > 0)
        .map((el) => ({ text: (el.textContent ?? '').trim(), icon: !!el.querySelector('svg'), cls: el.className })));
    for (const c of chips) {
        if (c.text.length === 0) add('status-colour-only', `a status chip has no text (${c.cls})`);
        if (!c.icon) add('status-colour-only', `status chip "${c.text}" has no icon`);
    }

    // 3. Keyboard only: Tab reaches every visible control, each with a visible focus indicator, and focus is never trapped.
    const expected = await page.evaluate(() => [...document.querySelectorAll<HTMLElement>('a[href], button:not([disabled]), input:not([type=hidden]):not([disabled]), select:not([disabled]), textarea:not([disabled]), summary, [tabindex]:not([tabindex="-1"])')]
        .filter((el) => { const r = el.getBoundingClientRect(); const st = getComputedStyle(el); return r.width > 0 && r.height > 0 && st.visibility !== 'hidden' && st.display !== 'none' && !el.closest('[inert], [hidden]') && !(el instanceof HTMLInputElement && el.type === 'file' && r.width < 2); }).length);
    // Reset the sequential-focus starting point to the top of the document, as a fresh page load has it.
    await page.evaluate(() => { (document.activeElement as HTMLElement | null)?.blur(); window.scrollTo(0, 0); const b = document.body; b.setAttribute('tabindex', '-1'); b.focus({ preventScroll: true }); b.removeAttribute('tabindex'); window.getSelection()?.removeAllRanges(); });
    const seen = new Set<string>();
    let noRing = 0; let steps = 0; let trapped = false; let last = '';
    for (; steps < Math.min(expected + 12, 90); steps++) {
        await page.keyboard.press('Tab');
        const f = await page.evaluate(() => {
            const el = document.activeElement as HTMLElement | null;
            if (!el || el === document.body || el === document.documentElement) return null;
            const st = getComputedStyle(el);
            const ring = (st.outlineStyle !== 'none' && parseFloat(st.outlineWidth) > 0) || st.boxShadow !== 'none';
            const parentRing = el.closest('label')?.matches(':focus-within') ? getComputedStyle(el.closest('label')!).boxShadow !== 'none' : false;
            const path: string[] = []; for (let n: HTMLElement | null = el; n && path.length < 3; n = n.parentElement) path.push(n.tagName.toLowerCase() + (n.id ? '#' + n.id : ''));
            const idx = [...document.querySelectorAll('*')].indexOf(el);
            return { key: idx + ' ' + path.join('<') + ':' + (el.textContent ?? '').trim().slice(0, 20), ring: ring || parentRing, name: el.tagName.toLowerCase() + ' "' + (el.getAttribute('aria-label') ?? el.textContent ?? el.getAttribute('name') ?? '').trim().slice(0, 24) + '"' };
        });
        if (f === null) { if (seen.size > 0) break; continue; }
        if (f.key === last) { trapped = true; break; }
        last = f.key; seen.add(f.key);
        if (!f.ring) { noRing++; add('keyboard', `focus is not visible on ${f.name}`); }
    }
    if (trapped) add('keyboard', 'focus is stuck on one control (a keyboard trap)');
    if (expected > 0 && seen.size === 0) add('keyboard', 'Tab reaches no control');
    // Livewire wrappers and radio groups reduce the distinct count; allow a control that shares a key, but not a missing half.
    if (seen.size < expected * 0.6) add('keyboard', `Tab reached ${seen.size} of ${expected} visible controls (reached: ${[...seen].join(' | ')})`);
    void noRing;

    // 4. Grayscale evidence for the status-by-colour check.
    await page.addStyleTag({ content: 'html{filter:grayscale(1)!important}' }).then(async (tag) => {
        await page.screenshot({ path: `${shotsDir(app)}/${screen}-gray-${width}.png`, fullPage: true });
        await tag.evaluate((el) => el.remove());
    });
    await page.evaluate(() => { (document.activeElement as HTMLElement | null)?.blur(); });
    return found;
}

/** Check at 390px and 360px; the screenshots at both widths are kept. */
export async function checkBoth(page: Page, app: string, screen: string, into: Finding[]): Promise<void> {
    for (const w of [390, 360]) into.push(...(await checkScreen(page, app, screen, w)));
    await page.setViewportSize({ width: 390, height: 844 });
}

/**
 * Desktop pass at 1440x900 (S23: "very narrow on PC"). Everything checkScreen checks (axe AA, no horizontal scroll, 44px targets,
 * header on one row) plus: the page content must use the width. The widest block directly inside `main` (or `.wb-main`) must be at
 * least 640px wide, and the header must span the full window, not a phone-sized column. The screenshot is `<screen>-1440.png`.
 */
export async function checkDesktop(page: Page, app: string, screen: string, into: Finding[], opts: { minColumn?: number } = {}): Promise<void> {
    into.push(...(await checkScreen(page, app, screen, 1440, 900)));
    // Account v2 (21 Nov 2026): account and judge forms are one 27rem column on purpose (owner review), so their floor is 400px.
    const account = await page.locator('main .wk-auth').count() > 0;
    const min = opts.minColumn ?? (account ? 400 : 640);
    const wide = await page.evaluate(() => {
        const main = document.querySelector<HTMLElement>('main');
        if (!main) return { column: 0, bar: 0, footer: 0 };
        const kids = [...main.children].map((c) => c.getBoundingClientRect().width);
        const h = document.querySelector<HTMLElement>('header');
        const header = h?.closest<HTMLElement>('.wb-top') ?? h;
        const footer = document.querySelector<HTMLElement>('footer');
        return { column: Math.max(0, ...kids), bar: header?.getBoundingClientRect().width ?? 0, footer: footer?.getBoundingClientRect().width ?? 0 };
    });
    if (wide.column < min) into.push({ screen, width: 1440, kind: 'narrow', detail: `the widest content column is ${Math.round(wide.column)}px (needs ${min}px)` });
    if (wide.bar < 1400) into.push({ screen, width: 1440, kind: 'narrow', detail: `the header is ${Math.round(wide.bar)}px wide, not the full window` });
    if (wide.footer < 1400) into.push({ screen, width: 1440, kind: 'narrow', detail: `the footer is ${Math.round(wide.footer)}px wide, not the full window` });
    await page.setViewportSize({ width: 390, height: 844 });
}

/** Mobile pair plus the desktop pass: 390px, 360px and 1440px. */
export async function checkAll(page: Page, app: string, screen: string, into: Finding[]): Promise<void> {
    await checkBoth(page, app, screen, into);
    await checkDesktop(page, app, screen, into);
}

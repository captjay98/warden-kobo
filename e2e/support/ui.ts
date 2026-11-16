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
    await page.screenshot({ path: `${shotsDir(app)}/${screen}-${width}.png`, fullPage: true });

    const axe = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
    for (const v of axe.violations) found.push({ screen, width, kind: 'axe', detail: `${v.id} (${v.nodes.length}): ${v.help}` });

    const layout = await page.evaluate(() => {
        const overflow = document.documentElement.scrollWidth - window.innerWidth;
        const small: string[] = [];
        const controls = document.querySelectorAll<HTMLElement>('a[href], button, input:not([type=hidden]), select, textarea, [role=button], summary');
        controls.forEach((el) => {
            const r = el.getBoundingClientRect();
            const style = getComputedStyle(el);
            if (r.width === 0 || r.height === 0 || style.visibility === 'hidden' || style.display === 'none') return;
            // An inline link inside running text is exempt (WCAG 2.5.8 inline exception); labelled checkboxes count by their label.
            const inline = el.tagName === 'A' && el.closest('p, li') && style.display === 'inline';
            const label = el.closest('label');
            const box = label ? label.getBoundingClientRect() : r;
            if (!inline && (box.height < 44 || box.width < 44)) small.push(`${el.tagName.toLowerCase()}${el.id ? '#' + el.id : ''} "${(el.textContent ?? '').trim().slice(0, 24)}" ${Math.round(box.width)}x${Math.round(box.height)}`);
        });
        return { overflow, small };
    });
    if (layout.overflow > 0) found.push({ screen, width, kind: 'overflow', detail: `${layout.overflow}px of horizontal scroll` });
    for (const s of layout.small) found.push({ screen, width, kind: 'target', detail: s });
    return found;
}

/** Check at 390px and 360px; the screenshots at both widths are kept. */
export async function checkBoth(page: Page, app: string, screen: string, into: Finding[]): Promise<void> {
    for (const w of [390, 360]) into.push(...(await checkScreen(page, app, screen, w)));
    await page.setViewportSize({ width: 390, height: 844 });
}

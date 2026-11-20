import type { Locator, Page } from '@playwright/test';

export type WakeLog = { disabledAt: number | null; lineAt: number | null; before: string; atLine: string | null; font: number | null; live: string | null; text: string };

/**
 * Clicks a plain-form submit button from inside the page and records, every 50 ms, when the button is disabled and when the
 * waking line becomes visible (and where the button is then). The log is kept in sessionStorage, which survives the
 * navigation: Playwright's own locators wait for a pending navigation, so they cannot see the page while the POST is held.
 */
export async function clickAndRecord(button: Locator): Promise<void> {
    await button.evaluate((b: HTMLButtonElement) => {
        const form = b.form!;
        const line = form.querySelector('[data-wk-wake-line]') as HTMLElement;
        const rect = () => JSON.stringify(b.getBoundingClientRect());
        const start = performance.now();
        const log: Record<string, unknown> = { disabledAt: null, lineAt: null, before: rect(), atLine: null, font: null, live: line.getAttribute('aria-live'), text: line.textContent!.trim().replace(/\s+/g, ' ') };
        const save = () => sessionStorage.setItem('wk-wake-log', JSON.stringify(log));
        save();
        setInterval(() => {
            const t = Math.round(performance.now() - start);
            if (log.disabledAt === null && b.disabled) log.disabledAt = t;
            if (log.lineAt === null && line.checkVisibility({ visibilityProperty: true })) {
                log.lineAt = t; log.atLine = rect(); log.font = parseFloat(getComputedStyle(line).fontSize);
            }
            save();
        }, 50);
        setTimeout(() => b.click(), 0);
    });
}

export async function readLog(page: Page): Promise<WakeLog> {
    return JSON.parse((await page.evaluate(() => sessionStorage.getItem('wk-wake-log'))) ?? 'null');
}

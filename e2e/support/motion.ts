import { expect, type Page } from '@playwright/test';

// Shared checks for the motion and haptics specs (both apps). The vibrate stub and a class recorder are installed before any script runs.
export async function stubHaptics(page: Page) {
    await page.addInitScript(() => {
        const w = window as any;
        w.__vib = [];
        w.__seen = new Set<string>();
        Object.defineProperty(navigator, 'vibrate', { configurable: true, value: (p: unknown) => { w.__vib.push(p); return true; } });
        new MutationObserver((list) => {
            for (const m of list) {
                const t = m.target as Element;
                if (t.classList) for (const c of ['wk-shake', 'wk-pop', 'wk-check']) if (t.classList.contains(c)) w.__seen.add(c);
            }
        }).observe(document, { attributes: true, attributeFilter: ['class'], subtree: true });
    });
}
export const vibrations = (page: Page) => page.evaluate(() => (window as any).__vib as unknown[]);
export const sawClass = (page: Page, c: string) => page.evaluate((x) => (window as any).__seen.has(x), c);

/** On the console with a deal in "arrived": the keypad pops and taps, a wrong code shakes with its text, the right code vibrates once. */
export async function exerciseCodes(page: Page, buyerTab: string, driverTab: string) {
    await page.setViewportSize({ width: 1366, height: 768 });
    await page.goto('/console');
    await page.waitForTimeout(800);
    expect(await vibrations(page), 'no vibration on load').toEqual([]);

    await page.getByRole('tab', { name: buyerTab }).click();
    await page.getByRole('button', { name: 'Show my codes' }).click();
    const note = page.locator('#wk-codes-note');
    await expect(note).toBeVisible();
    const codes = [(await note.locator('b').nth(0).innerText()).trim(), (await note.locator('b').nth(1).innerText()).trim()];
    const wrong = ['0000', '1111', '2222', '3333'].find((c) => !codes.includes(c))!;
    await page.getByRole('tab', { name: driverTab }).click();
    const press = async (digits: string) => { for (const d of digits) await page.locator('[aria-label="Keypad"]').getByRole('button', { name: d, exact: true }).click(); };

    expect(await vibrations(page), 'a tab switch does not vibrate').toEqual([]);
    await press(wrong);
    expect(await vibrations(page)).toEqual([10, 10, 10, 10]);
    expect(await sawClass(page, 'wk-pop')).toBe(true);

    await page.getByRole('button', { name: 'Enter code' }).click();
    const error = page.locator('[role="alert"]').filter({ hasText: /\S/ }).first();
    await expect(error, 'the text error stays').toBeVisible({ timeout: 10_000 });
    await expect.poll(() => sawClass(page, 'wk-shake')).toBe(true);
    await expect.poll(async () => JSON.stringify((await vibrations(page)).slice(4))).toBe(JSON.stringify([[30, 40, 30]]));

    for (let i = 0; i < 4; i++) await page.getByRole('button', { name: 'Delete last digit' }).click();
    await press(codes[0]);
    await page.getByRole('button', { name: 'Enter code' }).click();
    await expect.poll(async () => (await vibrations(page)).filter((v) => v === 20).length, { timeout: 15_000 }).toBe(1);
    expect(await sawClass(page, 'wk-check')).toBe(true);
}

/** With prefers-reduced-motion nothing animates, nothing stays hidden, and nothing vibrates. */
export async function reducedMotionChecks(page: Page, path: string) {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto(path);
    await page.waitForTimeout(300);
    const r = await page.evaluate(() => {
        const bad: string[] = [];
        for (const el of document.querySelectorAll('body *')) {
            const cs = getComputedStyle(el);
            if (cs.animationName !== 'none' && cs.animationDuration !== '0s') bad.push(`animation ${el.className}`);
            if (cs.transitionDuration.split(',').some((d) => d.trim() !== '0s')) bad.push(`transition ${el.className}`);
            if (el.getClientRects().length && cs.opacity === '0' && !(el as HTMLElement).hidden) bad.push(`hidden ${el.tagName} ${el.className}`);
        }
        return bad.slice(0, 5);
    });
    expect(r).toEqual([]);
    await page.getByRole('heading', { level: 1 }).first().waitFor();
    expect(await vibrations(page)).toEqual([]);
}

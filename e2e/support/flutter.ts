import { execFileSync } from 'node:child_process';
import { createHmac } from 'node:crypto';
import { expect, type Page } from '@playwright/test';
import { apps } from '../playwright.config';
import { artisan } from './app';

// Driving the MaiGida Flutter Web app the way a screen reader sees it: Flutter draws to a canvas, and its accessibility
// tree (turned on below) exposes every button as role=button with its text, and every TubaliTextField as an <input>
// whose aria-label starts with the field's visible label.

const db = apps['mai-gida'].db;

/** Open a route of the app (hash routing under /app/) and turn on the accessibility tree. */
export async function open(page: Page, route: string): Promise<void> {
    if (page.url().includes('/app/')) {
        // The app keeps its sign-in in memory on the web, so a reload would sign the member out. Move the hash through another
        // route first so the target screen is built fresh and fetches current data.
        await page.evaluate(() => { location.hash = '/inbox'; });
        await page.waitForTimeout(500);
        await page.evaluate((r) => { location.hash = r; }, route);
        await page.waitForTimeout(500);
    } else {
        await page.goto(`/app/#${route}`);
    }
    await page.waitForSelector('flutter-view, flt-glass-pane', { timeout: 30_000 });
    await enableSemantics(page);
}

export async function enableSemantics(page: Page): Promise<void> {
    await page.waitForTimeout(400);
    await page.evaluate(() => (document.querySelector('flt-semantics-placeholder') as HTMLElement | null)?.click());
    await page.waitForFunction(() => document.querySelectorAll('flt-semantics').length > 3, null, { timeout: 15_000 });
}

/** Scroll the app (mouse wheel over its middle) until `found` is true or the bottom is reached. */
async function scrollUntil(page: Page, found: () => Promise<boolean>): Promise<boolean> {
    const vp = page.viewportSize() ?? { width: 390, height: 844 };
    for (let i = 0; i < 12; i++) {
        if (await found()) return true;
        await page.mouse.move(vp.width / 2, vp.height / 2);
        await page.mouse.wheel(0, Math.round(vp.height * 0.6));
        await page.waitForTimeout(250);
    }
    return found();
}

/** A button by its visible text (exact, or a regex). */
export function button(page: Page, text: string | RegExp) {
    return page.locator('flt-semantics[role="button"]').filter({ hasText: text }).first();
}

export async function tap(page: Page, text: string | RegExp): Promise<void> {
    const b = button(page, text);
    await b.waitFor({ state: 'attached', timeout: 4_000 }).catch(() => undefined);
    await scrollUntil(page, async () => (await b.count()) > 0);
    await expect(b, `button ${text}`).toBeVisible({ timeout: 15_000 });
    await b.scrollIntoViewIfNeeded();
    await b.click();
}

/** Fill the input whose label starts with `label`, by typing into it as a person does (Flutter owns the editing element). */
export async function fill(page: Page, label: string, value: string): Promise<void> {
    const input = page.locator(`input[aria-label^="${label}"], textarea[aria-label^="${label}"]`).first();
    await input.waitFor({ state: 'attached', timeout: 4_000 }).catch(() => undefined);
    await scrollUntil(page, async () => (await input.count()) > 0);
    await expect(input, `field ${label}`).toBeAttached({ timeout: 15_000 });
    await input.click();
    await page.waitForTimeout(150);
    await page.keyboard.press('ControlOrMeta+A');
    await page.keyboard.press('Backspace');
    await page.keyboard.type(value, { delay: 15 });
    await page.waitForTimeout(150);
}

/** Wait until some node of the app's accessibility tree shows `text`, as text content or as its accessible name. */
export async function see(page: Page, text: string | RegExp, timeout = 20_000): Promise<void> {
    const source = typeof text === 'string' ? text : text.source;
    const flags = typeof text === 'string' ? '' : text.flags;
    const isRegex = typeof text !== 'string';
    try {
        await page.waitForFunction(({ source, flags, isRegex }) => {
            const hay = [...document.querySelectorAll('flt-semantics, input, textarea')]
                .map((e) => `${e.getAttribute('aria-label') ?? ''} ${(e as HTMLElement).innerText ?? ''} ${(e as HTMLInputElement).value ?? ''}`).join('\n');
            return isRegex ? new RegExp(source, flags).test(hay) : hay.includes(source);
        }, { source, flags, isRegex }, { timeout });
    } catch {
        throw new Error(`the app never showed ${text}. It showed:\n${(await screenText(page)).slice(0, 1500)}`);
    }
}

/** All text the accessibility tree currently shows, in document order. */
export async function screenText(page: Page): Promise<string> {
    return page.evaluate(() => [...document.querySelectorAll('flt-semantics, input, textarea')]
        .map((e) => `${e.getAttribute('aria-label') ?? ''} ${(e as HTMLElement).innerText ?? ''}`.trim())
        .filter((t, i, all) => t !== '' && all.indexOf(t) === i).join(' | '));
}

/** Run SQL against the app's e2e database and return the first column of the first row. */
export function sql(query: string): string {
    return execFileSync('psql', ['-h', '127.0.0.1', '-U', process.env.DB_USERNAME ?? 'postgres', '-d', db, '-Atc', query], {
        env: { ...process.env, PGPASSWORD: process.env.DB_PASSWORD ?? 'postgres' },
    }).toString().trim().split('\n')[0] ?? '';
}

/** The six-digit code the simulated SMS wrote to this phone's own inbox (no real SMS is sent in the sandbox). */
export function otpFor(phone: string): string {
    const body = sql(`select m.body from sms_messages m join users u on u.id = m.to_user_id where u.phone = '${phone.replace(/'/g, '')}' and m.kind = 'otp' order by m.id desc limit 1`);
    const m = body.match(/\b(\d{6})\b/);
    if (!m) throw new Error(`no OTP for ${phone}: ${body}`);
    return m[1];
}

/** The bank's side: the signed Paystack charge.success for the letting's dedicated account, as the sandbox builds it. */
export async function bankTransferLands(baseURL: string, ref: string): Promise<void> {
    const payload = artisan('mai-gida', 'tinker', `--execute=echo json_encode(app(App\\Services\\Payments\\SandboxVirtualAccount::class)->simulateChargeSuccess(App\\Models\\VirtualAccount::query()->where('letting_id', App\\Models\\Letting::query()->where('ref', '${ref}')->value('id'))->firstOrFail()));`);
    const body = payload.slice(payload.indexOf('{'));
    const signature = createHmac('sha512', 'e2e-paystack-secret').update(body).digest('hex');
    const res = await fetch(`${baseURL}/api/v1/webhooks/nip`, { method: 'POST', headers: { 'content-type': 'application/json', accept: 'application/json', 'x-paystack-signature': signature }, body });
    expect(res.status, await res.clone().text()).toBe(200);
}

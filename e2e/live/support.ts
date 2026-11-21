/*
 * Live-check judge accounts.
 * A normal run signs in as ONE fixed judge per app (judgeSession) and creates none. Only if that judge does not exist yet
 * does it sign up once, with the access code. Nothing here writes to the database or deletes accounts.
 *   WK_LIVE_URL            the CloudFront address of the app
 *   WK_LIVE_CODE           the judge access code (needed only for the one-time sign-up and for WK_LIVE_SIGNUP=1 specs)
 *   WK_LIVE_JUDGE_NAME     the fixed judge's name, default "Live checks"
 *   WK_LIVE_JUDGE_PASSWORD its password, default "live-check-password-1"
 *   WK_LIVE_SIGNUP=1       runs the specs whose purpose is sign-up itself (signup-measure); they use judgeSignUp and make new judges
 * Members (phone + password, no email) work the same way through memberSession(page, role): one fixed member per role and app.
 *   WK_LIVE_<ROLE>_PHONE   ROLE is VENDOR, DRIVER, BUYER, LATE (waybill-safe) or FARMER (input-run); default 0803110000N
 *   WK_LIVE_<ROLE>_NAME    default is a fixed name per role (e.g. "Live Vendor")
 *   WK_LIVE_MEMBER_PASSWORD  the fixed members' password, default "live-member-password-1"
 * Specs reuse the workspace: they draft their own deals/orders (MCP or the agent) and never depend on the seeded sample deal.
 */
import { expect, type Page } from '@playwright/test';

export const base = (): string => {
    const u = process.env.WK_LIVE_URL;
    if (!u) throw new Error('Set WK_LIVE_URL to the CloudFront address.');
    return u.replace(/\/$/, '');
};

/** Every host a page talks to; the rule is the app's own address and its own S3 bucket, nothing else (R28.4). */
export function watchHosts(page: Page, hosts: Set<string>) {
    page.on('request', (r) => {
        if (/^https?:/.test(r.url())) hosts.add(new URL(r.url()).host);
    });
}

export function assertOnlyOwnHosts(hosts: Set<string>) {
    const own = new URL(base()).host;
    const foreign = [...hosts].filter((h) => h !== own && !/^[a-z0-9.-]*\.s3(\.[a-z0-9-]+)?\.amazonaws\.com$/.test(h));
    expect(foreign, `hosts other than the app and its own bucket: ${foreign.join(', ')}`).toEqual([]);
}

/** Prints one line per sign-up POST the page makes, so a run can be counted: grep 'LIVE signup-post'. */
function countSignups(page: Page) {
    page.on('request', (r) => { if (r.method() === 'POST' && /\/judge\/signup$/.test(new URL(r.url()).pathname)) console.log('LIVE signup-post'); });
}

/**
 * Member sign-up is a Livewire form, so its submit is a POST to /livewire/update carrying the wk-sign-up component, not a POST to
 * /sign-up. Prints one line per such POST (and per plain POST to /sign-up): grep 'LIVE signup-post'.
 */
function countMemberSignups(page: Page) {
    page.on('request', (r) => {
        if (r.method() !== 'POST') return;
        const path = new URL(r.url()).pathname;
        if (/\/sign-up$/.test(path) || (/\/livewire[^/]*\/update$/.test(path) && (r.postData() ?? '').includes('sign-up'))) console.log('LIVE signup-post member');
    });
}

const MEMBERS: Record<string, { phone: string; name: string }> = {
    vendor: { phone: '08031100001', name: 'Live Vendor' },
    driver: { phone: '08031100002', name: 'Live Driver' },
    buyer: { phone: '08031100003', name: 'Live Buyer' },
    late: { phone: '08031100004', name: 'Live Latecomer' },
    farmer: { phone: '08031100005', name: 'Live Farmer' },
};

/** The fixed live-check member for a role: phone and name from env, with the defaults above. */
export function memberFor(role: string): { phone: string; name: string } {
    const d = MEMBERS[role] ?? { phone: '08031100099', name: `Live ${role}` };
    const key = role.toUpperCase();
    return { phone: process.env[`WK_LIVE_${key}_PHONE`] ?? d.phone, name: process.env[`WK_LIVE_${key}_NAME`] ?? d.name };
}

/**
 * Sign in as the fixed live-check member for a role; sign up once (verifying through the in-app inbox, as a member does) only if
 * that member does not exist yet. A normal run makes no member sign-up POST. Returns the member's phone number.
 */
export async function memberSession(page: Page, role: string): Promise<string> {
    countMemberSignups(page);
    const { phone, name } = memberFor(role);
    const password = process.env.WK_LIVE_MEMBER_PASSWORD ?? 'live-member-password-1';
    const landing = (process.env.WK_LIVE_APP ?? 'waybill-safe') === 'input-run' ? /\/orders/ : /\/deals/;
    await page.goto('/sign-in');
    await page.getByLabel('Phone number').fill(phone);
    await page.getByLabel(/^Password/).fill(password);
    await page.getByRole('button', { name: 'Sign in' }).click();
    await page.waitForLoadState('networkidle');
    if (landing.test(page.url())) return phone;
    await page.goto('/sign-up');
    await page.getByLabel('Your name').fill(name);
    await page.getByLabel('Phone number').fill(phone);
    await page.getByLabel(/^Password/).fill(password);
    await page.getByRole('button', { name: 'Sign up' }).click();
    await page.waitForURL(/verify-phone/, { timeout: 60_000 });
    await page.goto('/inbox');
    const code = /(\d{6})/.exec(await page.locator('.wk-inbox__body').first().innerText())?.[1];
    expect(code, 'a verification code is in the inbox').toBeTruthy();
    await page.goto('/verify-phone');
    await page.getByLabel('6-digit code').fill(code!);
    await page.getByRole('button', { name: 'Verify' }).click();
    await page.waitForURL(landing, { timeout: 60_000 });
    return phone;
}

let n = 0;
export const judgeName = () => `Live${Date.now().toString(36)}${n++}`;

export async function judgeSignUp(page: Page, name = judgeName()): Promise<string> {
    countSignups(page);
    await page.goto('/judge/signup');
    await page.getByLabel('Access code').fill(process.env.WK_LIVE_CODE ?? '');
    await page.getByLabel('Judge name').fill(name);
    await page.getByLabel('Password').fill('live-check-password-1');
    await page.getByRole('button', { name: 'Enter the sandbox' }).click();
    await page.waitForLoadState('networkidle');
    return name;
}

/** Sign in as the one fixed live-check judge; sign up once (with the access code) only if it does not exist yet. */
export async function judgeSession(page: Page): Promise<string> {
    countSignups(page);
    const name = process.env.WK_LIVE_JUDGE_NAME ?? 'Live checks';
    const password = process.env.WK_LIVE_JUDGE_PASSWORD ?? 'live-check-password-1';
    await page.goto('/judge/login');
    await page.getByLabel('Judge name').fill(name);
    await page.getByLabel('Password').fill(password);
    await page.getByRole('button', { name: 'Sign in' }).click();
    await page.waitForLoadState('networkidle');
    if (!/\/judge\/login/.test(page.url())) return name;
    await page.goto('/judge/signup');
    await page.getByLabel('Access code').fill(process.env.WK_LIVE_CODE ?? '');
    await page.getByLabel('Judge name').fill(name);
    await page.getByLabel('Password').fill(password);
    await page.getByRole('button', { name: 'Enter the sandbox' }).click();
    await page.waitForLoadState('networkidle');
    return name;
}

/**
 * Start over on the reused judge workspace (there is no workspace reset; the console's "New deal"/"New order" only opens the create
 * screen). The Time Machine moves this workspace's clock 2 x 72 hours on and the sweeper settles what earlier runs left: a held deal
 * past its dispatch deadline is refunded, an open draft expires. So leftovers stop counting against the judge's live-deal limit (3)
 * and the spec's own new deal is the newest one. Returns the console's HTTP status.
 */
export async function startOver(page: Page): Promise<number> {
    await page.setViewportSize({ width: 1366, height: 768 });
    const status = (await page.goto('/console'))?.status() ?? 0;
    if (status !== 200) return status;
    await page.getByRole('button', { name: 'Time Machine' }).click();
    const drawer = page.locator('#wk-drawer-time');
    const ahead = async () => Number(/clock is (\d+) hours ahead/.exec(await drawer.innerText())?.[1] ?? NaN);
    for (let i = 0; i < 2; i++) {
        const before = await ahead();
        await drawer.getByRole('button', { name: '+72h' }).click();
        await expect.poll(ahead, { timeout: 60_000 }).toBe(before + 72);
    }
    await drawer.getByRole('button', { name: 'Close' }).click();
    return status;
}

/** Generates a connection token in the console drawer (the same way a judge does). */
export async function connectToken(page: Page, label = 'Live check AI'): Promise<string> {
    await page.setViewportSize({ width: 1366, height: 768 });
    await page.goto('/console');
    await page.getByRole('button', { name: 'Connect your own AI' }).click();
    const drawer = page.locator('#wk-drawer-connect');
    await drawer.getByLabel('Name this connection').fill(label);
    await drawer.getByRole('button', { name: 'Generate token', exact: true }).click();
    const secret = drawer.locator('.wk-connect__secret');
    await expect(secret).toBeVisible({ timeout: 60_000 });
    return (await secret.innerText()).trim();
}

/** A minimal real MCP client over HTTP: JSON-RPC 2.0 with fetch. */
export function mcp(path: string, token: string | null, url = base()) {
    const endpoint = `${url}${path}`;
    let id = 1;
    const send = async (method: string, params: unknown, extra: Record<string, string> = {}) => {
        const res = await fetch(endpoint, {
            method: 'POST',
            headers: { 'content-type': 'application/json', accept: 'application/json, text/event-stream', ...(token ? { authorization: `Bearer ${token}` } : {}), ...extra },
            body: JSON.stringify({ jsonrpc: '2.0', id: id++, method, params }),
        });
        const text = await res.text();
        let json: any = null;
        try { json = JSON.parse(text); } catch { /* not JSON */ }
        return { status: res.status, headers: res.headers, text, json };
    };
    return {
        endpoint, send,
        initialize: () => send('initialize', { protocolVersion: '2025-06-18', capabilities: {}, clientInfo: { name: 'live-check', version: '1.0.0' } }),
        listTools: () => send('tools/list', {}),
        call: async (name: string, args: Record<string, unknown>) => {
            const r = await send('tools/call', { name, arguments: args });
            const content = r.json?.result?.content?.[0]?.text;
            let data: any = null;
            try { data = content ? JSON.parse(content) : null; } catch { data = content; }
            return { ...r, data };
        },
    };
}

export const noCors = (h: Headers) => [...h.keys()].filter((k) => k.toLowerCase().startsWith('access-control-allow')).length === 0;

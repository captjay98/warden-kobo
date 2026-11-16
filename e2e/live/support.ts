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

let n = 0;
export const judgeName = () => `Live${Date.now().toString(36)}${n++}`;

export async function judgeSignUp(page: Page, name = judgeName()): Promise<string> {
    await page.goto('/judge/signup');
    await page.getByLabel('Access code').fill(process.env.WK_LIVE_CODE ?? '');
    await page.getByLabel('Judge name').fill(name);
    await page.getByLabel('Password').fill('live-check-password-1');
    await page.getByRole('button', { name: 'Enter the sandbox' }).click();
    await page.waitForLoadState('networkidle');
    return name;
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

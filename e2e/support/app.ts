import { execFileSync } from 'node:child_process';
import { test, type Page } from '@playwright/test';
import { apps } from '../playwright.config';

export type AppName = keyof typeof apps;

const env = (app: AppName) => ({
    ...process.env,
    APP_ENV: 'testing',
    APP_KEY: 'base64:dUMGsI406ty2trUiu/ADquMqyTC2+f7SLPBCTKV5aJk=',
    DB_CONNECTION: 'pgsql',
    DB_HOST: process.env.DB_HOST ?? '127.0.0.1',
    DB_PORT: process.env.DB_PORT ?? '5432',
    DB_USERNAME: process.env.DB_USERNAME ?? 'postgres',
    DB_PASSWORD: process.env.DB_PASSWORD ?? 'postgres',
    DB_DATABASE: apps[app].db,
    JUDGE_ACCESS_CODE: 'e2e-access-code',
    JUDGE_ACCESS_UNTIL: '2099-01-01T00:00:00Z',
});

/** Run an artisan command in the app, with the same environment as its e2e server. */
export function artisan(app: AppName, ...args: string[]): string {
    return execFileSync('php', ['artisan', ...args], { cwd: apps[app].dir, env: env(app), stdio: 'pipe' }).toString().trim();
}

let counter = 0;
export const judgeName = () => `Judge${Date.now().toString(36)}${counter++}`;

// The app allows 10 sign-ups per IP per minute (JudgeSignup::PER_IP). The suite signs up more judges than that, so stay under it.
const signUps: Record<string, number[]> = {};
async function waitForSignUpRoom(key: string) {
    const recent = (signUps[key] ??= []).filter((t) => Date.now() - t < 61_000);
    if (recent.length >= 9) await new Promise((r) => setTimeout(r, 61_000 - (Date.now() - (recent[0] ?? 0))));
    signUps[key] = [...recent.filter((t) => Date.now() - t < 61_000), Date.now()];
}

/** Sign up a new judge through the real form (shared access code); returns the judge name. */
export async function signUp(page: Page, name = judgeName()): Promise<string> {
    await waitForSignUpRoom(test.info().project.name);
    await page.goto('/judge/signup');
    await page.getByLabel('Access code').fill('e2e-access-code');
    await page.getByLabel('Judge name').fill(name);
    await page.getByLabel('Password').fill('password-one-e2e');
    await page.getByRole('button', { name: 'Enter the sandbox' }).click();
    return name;
}

/** A connection token for the judge, printed by the testing-only command. */
export function tokenFor(app: AppName, judge: string): string {
    return artisan(app, 'warden:testing-token', judge, apps[app].ability, '--name=Playwright AI');
}

/** A minimal real MCP client: JSON-RPC 2.0 over fetch. */
export function mcp(app: AppName, token: string | null) {
    const url = `http://127.0.0.1:${apps[app].port}/mcp/${app}`;
    let id = 1;
    const send = async (method: string, params: unknown) => {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'content-type': 'application/json', accept: 'application/json, text/event-stream', ...(token ? { authorization: `Bearer ${token}` } : {}) },
            body: JSON.stringify({ jsonrpc: '2.0', id: id++, method, params }),
        });
        const text = await res.text();
        let json: any = null;
        try { json = JSON.parse(text); } catch { /* not JSON, e.g. a refusal page */ }
        return { status: res.status, headers: res.headers, text, json };
    };
    return {
        send,
        initialize: () => send('initialize', { protocolVersion: '2025-06-18', capabilities: {}, clientInfo: { name: 'playwright', version: '1.0.0' } }),
        listTools: () => send('tools/list', {}),
        call: async (name: string, args: Record<string, unknown>) => {
            const r = await send('tools/call', { name, arguments: args });
            const content = r.json?.result?.content?.[0]?.text;
            return { ...r, data: content ? safeParse(content) : null };
        },
    };
}

function safeParse(s: string) {
    try { return JSON.parse(s); } catch { return s; }
}

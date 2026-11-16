import { expect, test } from '@playwright/test';
import { mcp, signUp, type AppName } from './app';

// 12A.5 (R20.20, R20.13): generate shows the token, a reload hides it, regenerate kills the old token over real HTTP, and no
// copy block holds the literal token. Shared by both apps; each spec file passes its own name.
export function connectAiSpec(app: AppName, note: RegExp) {
    test(`${app}: the Connect your own AI drawer shows the token once and regenerate kills the old one`, async ({ page }) => {
        await signUp(page);
        await page.setViewportSize({ width: 1366, height: 768 });
        await page.goto('/console');
        await page.getByRole('button', { name: 'Connect your own AI' }).click();
        const drawer = page.locator('#wk-drawer-connect');
        await expect(drawer.getByText(note)).toBeVisible();
        await drawer.getByLabel('Name this connection').fill('Playwright Kiro');
        await drawer.getByRole('button', { name: 'Generate token', exact: true }).click();
        const secret = drawer.locator('.wk-connect__secret');
        await expect(secret).toBeVisible();
        const token = (await secret.innerText()).trim();
        expect(token).toMatch(/^\d+\|[A-Za-z0-9]{20,}$/);

        // The snippets never hold the literal token and use the environment variable.
        const code = await drawer.locator('.wk-connect__code').allInnerTexts();
        expect(code.join('\n')).not.toContain(token.split('|')[1]);
        expect(code.join('\n')).toContain('WK_MCP_TOKEN');
        expect(await page.evaluate(() => JSON.stringify([localStorage, sessionStorage]))).not.toContain(token.split('|')[1]);
        await page.screenshot({ path: `../docs/ui/shots/${app}/C4-connect-1366.png` });

        // The token works over real HTTP.
        const first = mcp(app, token);
        expect((await first.listTools()).status).toBe(200);

        // Regenerate: the new one works, the old one fails.
        await drawer.getByRole('button', { name: 'Regenerate token', exact: true }).click();
        await expect(secret).not.toHaveText(token);
        const fresh = (await secret.innerText()).trim();
        expect((await mcp(app, fresh).listTools()).status).toBe(200);
        expect((await mcp(app, token).listTools()).status).toBe(401);

        // A reload clears it.
        await page.reload();
        await page.getByRole('button', { name: 'Connect your own AI' }).click();
        await expect(page.locator('.wk-connect__secret')).toBeHidden();
        expect(await page.content()).not.toContain(fresh.split('|')[1]);

        await page.setViewportSize({ width: 390, height: 844 });
        await page.screenshot({ path: `../docs/ui/shots/${app}/C4-connect-390.png` });
    });
}

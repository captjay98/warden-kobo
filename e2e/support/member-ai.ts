import { expect, test, type Page } from '@playwright/test';
import { mcp, type AppName } from './app';

// 19.1 and 19.2 (R29, R20.20): a signed-up member opens Connect your own AI on their profile, generates a token (shown once), uses it
// over real HTTP, sees their own call in AI activity, and a revoke or regenerate kills the token at once. The token is draft-only.
const stamp = Date.now() % 100_000_000;
let n = 0;
const phone = () => `080${String(stamp + 5_000_000 + n++).padStart(8, '0')}`;

async function signUpMember(page: Page, name: string) {
    await page.goto('/sign-up');
    await page.getByLabel('Your name').fill(name);
    await page.getByLabel('Phone number').fill(phone());
    await page.getByLabel(/^Password/).fill('password-one-e2e');
    await page.getByRole('button', { name: 'Sign up' }).click();
    await page.waitForURL(/verify-phone/);
    await page.goto('/inbox');
    const text = await page.locator('.wk-inbox__body').first().innerText();
    const code = /(\d{6})/.exec(text)?.[1];
    expect(code, 'a verification code is in the inbox').toBeTruthy();
    await page.goto('/verify-phone');
    await page.getByLabel('6-digit code').fill(code!);
    await page.getByRole('button', { name: 'Verify' }).click();
    await page.waitForURL(/\/(deals|orders)/);
}

export function memberAiSpec(app: AppName, listTool: string) {
    test(`${app}: a member connects their own AI from the profile, sees only their own calls, and can revoke`, async ({ page }) => {
        test.setTimeout(120_000);
        await signUpMember(page, 'Ngozi Eze');
        await page.goto('/profile');
        await page.getByRole('button', { name: 'Connect your own AI' }).click();   // in-app review 7: one closed disclosure
        await expect(page.getByRole('heading', { name: 'Connect your own AI' })).toBeVisible();
        await expect(page.getByText('cannot approve', { exact: false }).first()).toBeVisible();

        const panel = page.locator('.wk-connect');
        await panel.getByLabel('Name this connection').fill('Playwright member AI');
        await panel.getByRole('button', { name: 'Generate token', exact: true }).click();
        const secret = panel.locator('.wk-connect__secret');
        await expect(secret).toBeVisible();
        const token = (await secret.innerText()).trim();
        expect(token).toMatch(/^\d+\|[A-Za-z0-9]{20,}$/);
        expect(await page.evaluate(() => JSON.stringify([localStorage, sessionStorage]))).not.toContain(token.split('|')[1]);
        await expect(panel.getByText(/Expires/).first()).toBeVisible();

        // Over real HTTP: the tool list is the reviewed list and the member's own list is empty.
        const client = mcp(app, token);
        const tools = (await client.listTools()).json.result.tools.map((t: any) => t.name);
        expect(tools).toContain(listTool);
        expect(tools.join(' ')).not.toMatch(/approve|execute|invite|claim|accept/);
        const own = await client.call(listTool, {});
        expect(own.status).toBe(200);
        expect(JSON.stringify(own.data)).toMatch(/\[\]/);
        // An unknown field is refused by name.
        expect(JSON.stringify((await client.call(listTool, { role: 'buyer' })).json)).toContain('role');

        // The member's own call shows in their feed within a poll.
        await expect(page.locator('.wk-activity').getByText(listTool).first()).toBeVisible({ timeout: 15_000 });
        await page.setViewportSize({ width: 390, height: 844 });
        await page.screenshot({ path: `../docs/ui/shots/${app}/C4-member-profile-390.png`, fullPage: true });
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);

        // A reload hides the token; regenerate kills the old one; revoke kills the new one.
        await page.reload();
        await page.getByRole('button', { name: 'Connect your own AI' }).click();   // the disclosure starts closed after a reload
        await expect(page.locator('.wk-connect__secret')).toBeHidden();
        await panel.getByRole('button', { name: 'Regenerate token', exact: true }).click();
        await expect(secret).toBeVisible();
        const fresh = (await secret.innerText()).trim();
        expect((await mcp(app, token).listTools()).status).toBe(401);
        expect((await mcp(app, fresh).listTools()).status).toBe(200);
        await panel.getByRole('button', { name: 'Revoke token', exact: true }).click();
        await expect(panel.getByText('revoked', { exact: false }).first()).toBeVisible();
        expect((await mcp(app, fresh).listTools()).status).toBe(401);
    });

    test(`${app}: a second member's token never sees the first member's calls or orders`, async ({ browser }) => {
        test.setTimeout(120_000);
        const baseURL = test.info().project.use.baseURL as string;
        const tokens: string[] = [];
        for (const name of ['Ada One', 'Bola Two']) {
            const context = await browser.newContext({ baseURL });
            const page = await context.newPage();
            await signUpMember(page, name);
            await page.goto('/profile');
            await page.getByRole('button', { name: 'Connect your own AI' }).click();
            const panel = page.locator('.wk-connect');
            await panel.getByLabel('Name this connection').fill(`${name} AI`);
            await panel.getByRole('button', { name: 'Generate token', exact: true }).click();
            await expect(panel.locator('.wk-connect__secret')).toBeVisible();
            tokens.push((await panel.locator('.wk-connect__secret').innerText()).trim());
            expect(tokens.at(-1)).toMatch(/^\d+\|/);
            if (tokens.length === 1) await mcp(app, tokens[0]).call(listTool, {});
            else {
                await mcp(app, tokens[1]).call(listTool, {});
                await expect(page.locator('.wk-activity').getByText('Bola Two AI').first()).toBeVisible({ timeout: 15_000 });
                await expect(page.locator('.wk-activity').getByText('Ada One AI')).toHaveCount(0);
            }
            await context.close();
        }
    });
}

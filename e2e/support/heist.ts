import { expect, test } from '@playwright/test';
import { signUp, type AppName } from './app';
import { checkScreen, shotsDir, type Finding } from './ui';

/**
 * HEIST-R1 to R8: Break It as a heist. The judge is the thief; the counter reads Stolen: ₦0 of the vault; the double release is
 * two real parallel requests; every attempt puts one line on the board with the naive wallet beside it.
 */
export function heistSpec(app: AppName, amount: string) {
    test(`${app}: the double release overlaps and one wins, and the counter stays at zero`, async ({ page }) => {
        await signUp(page);
        await page.setViewportSize({ width: 1366, height: 768 });
        await page.goto('/console');
        await page.getByRole('button', { name: 'Break It' }).click();
        await expect(page.getByText(`Stolen: ₦0 of ${amount}`)).toBeVisible({ timeout: 30_000 });
        await page.getByRole('button', { name: 'Double release', exact: true }).click();
        await expect(page.getByText('they overlapped in time')).toBeVisible({ timeout: 30_000 });
        const board = page.getByRole('region', { name: 'Board' });
        await expect(board.getByText('One release won. The other was refused.')).toBeVisible({ timeout: 30_000 });
        await expect(board.getByText('Naive wallet').first()).toBeVisible();
        await expect(page.getByText(`Stolen: ₦0 of ${amount}`)).toBeVisible();
    });

    test(`${app}: guess the code locks, the text box refuses a changed byte, the fee at the door says the one path`, async ({ page }) => {
        await signUp(page);
        await page.setViewportSize({ width: 390, height: 844 });
        await page.goto('/console');
        await page.getByRole('button', { name: 'Break It' }).click();
        await expect(page.getByText(`Stolen: ₦0 of ${amount}`)).toBeVisible({ timeout: 30_000 });
        const board = page.getByRole('region', { name: 'Board' });
        await page.getByRole('button', { name: 'More attacks' }).click();   // in-app review 4: the three form attacks sit under one disclosure

        const guess = page.getByRole('textbox', { name: 'Guess the code' });
        for (let i = 0; i < 5; i++) {
            await guess.fill('0000');
            await expect(guess).toHaveValue('0000');   // a late morph from the last reply must not empty the box before the click
            await page.getByRole('button', { name: 'Guess the code', exact: true }).click();
            // C2 (tour 21 Nov): the latest attack is one full article; earlier ones are one line each under "Earlier attacks".
            await expect(board.getByRole('article')).toHaveCount(1, { timeout: 30_000 });
            await expect(board.locator('.wk-heist__earlier li')).toHaveCount(i, { timeout: 30_000 });
        }
        await expect(page.getByText(/Locked until \d\d:\d\d UTC\./).first()).toBeVisible();

        const box = page.getByRole('textbox', { name: 'Edit the approved text' });
        await box.fill((await box.inputValue()).replace('"version":2', '"version":3'));
        await page.getByRole('button', { name: 'Send the text' }).click();
        await expect(board.getByText('The text changed. The hash no longer matches.')).toBeVisible({ timeout: 30_000 });

        await page.getByRole('textbox', { name: 'Kobo to add' }).fill('250000');
        await page.getByRole('button', { name: 'Add a fee at the door' }).click();
        await expect(page.getByText(`Only a new draft that the ${app === 'input-run' ? 'farmer' : 'buyer'} approves or declines can change the price.`)).toBeVisible();   // the approver's label from config/roles.php
        await expect(page.getByText('A fee was added after approval. The payout plan refused it.')).toBeVisible({ timeout: 30_000 });
        await expect(page.getByText(`Stolen: ₦0 of ${amount}`)).toBeVisible();
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
        await page.screenshot({ path: `${shotsDir(app)}/H1-390.png`, fullPage: true });
        await page.setViewportSize({ width: 360, height: 800 });
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
        await page.screenshot({ path: `${shotsDir(app)}/H1-360.png`, fullPage: true });
    });

    test(`${app}: time travel pays the approved payees only and the total endpoint reads two integers`, async ({ page, request }) => {
        await signUp(page);
        await page.setViewportSize({ width: 1366, height: 768 });
        await page.goto('/console');
        await page.getByRole('button', { name: 'Break It' }).click();
        await expect(page.getByText(`Stolen: ₦0 of ${amount}`)).toBeVisible({ timeout: 30_000 });
        // In-app review 4: the +24/48/72 block left Break It; the Time Machine drawer holds the one set of buttons.
        await page.getByRole('button', { name: 'Duplicate webhook', exact: true }).click();
        await expect(page.getByRole('region', { name: 'Board' }).getByRole('article')).toHaveCount(1, { timeout: 30_000 });
        await page.locator('#wk-drawer-bar').getByRole('button', { name: 'Time Machine' }).click();
        await page.locator('#wk-drawer-time').getByRole('button', { name: '+72h' }).click();
        await expect(page.locator('#wk-drawer-time')).toContainText('72 hours ahead', { timeout: 30_000 });
        const total = await request.get('/wk/heist-total');
        expect(total.ok()).toBe(true);
        const body = await total.json();
        expect(Object.keys(body).sort()).toEqual(['stolen_minor', 'tried']);
        expect(body.tried).toBeGreaterThan(0);
        expect(body.stolen_minor).toBe(0);
        expect(total.headers()['set-cookie']).toBeUndefined();
        const findings: Finding[] = [];
        findings.push(...await checkScreen(page, app, 'H1', 1366, 768));
        expect(findings.filter((f) => f.kind !== 'info')).toEqual([]);
    });

    // H4.2: the browser matrix. Axe AA, no horizontal scroll, every target 44px, at the four widths (InputRun also dark).
    for (const scheme of app === 'input-run' ? ['light', 'dark'] as const : ['light'] as const) {
        test.describe(`${app} ${scheme}`, () => {
            test.use({ colorScheme: scheme });
            test(`${app}: the heist screen passes the matrix at 1440, 1024, 390 and 360 (${scheme})`, async ({ page }) => {
                await signUp(page);
                await page.setViewportSize({ width: 1440, height: 900 });
                await page.goto('/console');
                await page.getByRole('button', { name: 'Break It' }).click();
                await expect(page.getByText(`Stolen: ₦0 of ${amount}`)).toBeVisible({ timeout: 30_000 });
                await page.getByRole('button', { name: 'Duplicate webhook', exact: true }).click();
                await expect(page.getByRole('region', { name: 'Board' }).getByText('Same payment notice twice. Refused.')).toBeVisible({ timeout: 30_000 });
                const findings: Finding[] = [];
                for (const [w, h] of [[1440, 900], [1024, 768], [390, 844], [360, 800]]) {
                    findings.push(...await checkScreen(page, app, `H1-${scheme}`, w, h));
                    const sizes = await page.evaluate(() => [...document.querySelectorAll<HTMLElement>('#wk-drawer-breakit *')].filter((e) => e.childNodes.length && [...e.childNodes].some((n) => n.nodeType === 3 && (n.textContent ?? '').trim()) && getComputedStyle(e).display !== 'none').map((e) => parseFloat(getComputedStyle(e).fontSize)).filter((f) => f < 12));
                    expect(sizes, `no text under 12px at ${w}`).toEqual([]);
                }
                expect(findings.map((f) => `${f.screen}@${f.width} ${f.kind}: ${f.detail}`)).toEqual([]);
            });
        });
    }
}

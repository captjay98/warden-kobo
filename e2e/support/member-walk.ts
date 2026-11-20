import { expect, test, type Page } from '@playwright/test';
import type { AppName } from './app';
import { checkScreen, gateChecks, type Finding } from './ui';
import { walkLog } from './walk';

// Task 14.3 and the gates 10A.7 / 11A.7: the member screens at 1366x768 and 360px (the 390/360 runs are members-*.spec.ts),
// in light and, for InputRun, dark. Each screen: axe AA, no horizontal scroll, 44px targets, and at 1366 a keyboard pass.
const stamp = Date.now() % 100_000_000;
let n = 0;
const phone = () => `080${String(stamp + 7_000_000 + n++).padStart(8, '0')}`;

export function memberWalkSpec(app: AppName, list: string, schemes: Array<'light' | 'dark'>) {
    for (const scheme of schemes) {
        for (const [w, h] of [[1366, 768], [360, 800]] as const) {
            test(`${app}: member screens at ${w}px, ${scheme}`, async ({ page }) => {
                test.setTimeout(180_000);
                const log = walkLog(app, `member-${w}-${scheme}`);
                const found: Finding[] = [];
                await page.emulateMedia({ colorScheme: scheme });
                const check = async (screen: string) => {
                    const f = await checkScreen(page, app, `W-${screen}-${scheme}`, w, h);
                    if (w === 1366) f.push(...(await gateChecks(page, app, `W-${screen}-${scheme}`, w)));
                    found.push(...f);
                    log.step(`Open ${screen}`, `${page.url().replace(/^https?:\/\/[^/]+/, '')}: ${f.length ? f.map((x) => x.kind + ' ' + x.detail).join('; ') : 'axe clean, no horizontal scroll, 44px targets' + (w === 1366 ? ', keyboard pass' : '')}`, `W-${screen}-${scheme}-${w}.png`);
                };
                await page.setViewportSize({ width: w, height: h });
                await page.goto('/'); await check('M0-landing');
                await page.goto('/sign-in'); await check('S3-sign-in');
                await page.goto('/sign-up'); await check('S2-sign-up');
                await page.getByLabel('Your name').fill('Walk Member');
                await page.getByLabel('Phone number').fill(phone());
                await page.getByLabel(/^Password/).fill('password-one-e2e');
                await page.getByRole('button', { name: 'Sign up' }).click();
                await page.waitForURL(/verify-phone/);
                await check('S4-verify-phone');
                await page.goto('/inbox');
                const code = /(\d{6})/.exec(await page.locator('.wk-inbox__body').first().innerText())?.[1];
                await check('I1-inbox');
                await page.goto('/verify-phone');
                await page.getByLabel('6-digit code').fill(code!);
                await page.getByRole('button', { name: 'Verify' }).click();
                await page.waitForURL(/\/(deals|orders)/);
                await check(list);
                await page.goto('/profile');
                await page.getByRole('button', { name: 'Connect your own AI' }).click();   // in-app review 7: one closed disclosure under the payout form
                await expect(page.getByRole('heading', { name: 'Connect your own AI' })).toBeVisible();
                await check('S5-profile-connect-ai');
                const report = found.map((f) => `${f.screen} @${f.width} [${f.kind}] ${f.detail}`).join('\n');
                console.log(report || 'no findings');
                expect(found.length, report).toBe(0);
            });
        }
    }
}

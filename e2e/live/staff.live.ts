import { expect, test } from '@playwright/test';

// R28.7: the sample staff accounts exist on the live workspace and can sign in. WK_LIVE_STAFF is "phone:ENV_NAME,..." and each
// password is read from the environment variable of that name; nothing is printed except the phone and the result.
const out = (k: string, v: unknown) => console.log(`LIVE ${k}: ${typeof v === 'string' ? v : JSON.stringify(v)}`);
test('sample staff can sign in', async ({ browser }) => {
    for (const pair of (process.env.WK_LIVE_STAFF ?? '').split(',').filter(Boolean)) {
        const [phone, env] = pair.split(':');
        const page = await (await browser.newContext({ baseURL: process.env.WK_LIVE_URL })).newPage();
        await page.goto('/sign-in');
        await page.getByLabel('Phone number').fill(phone);
        await page.getByLabel(/^Password/).fill(process.env[env] ?? '');
        await page.getByRole('button', { name: 'Sign in' }).click();
        await page.waitForURL(/\/(deals|orders)/, { timeout: 60_000 });
        await page.goto('/profile');
        await expect(page.getByText(/Saved|payout/i).first()).toBeVisible();
        out('staff-sign-in', `${phone} ok`);
    }
});

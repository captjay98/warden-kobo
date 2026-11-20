import { expect, test } from '@playwright/test';
import { judgeName } from '../support/app';
import { clickAndRecord, readLog } from '../support/wake';

// Cold start: the first form after an idle spell shows "Waking up the database" after about 1.5 s and the button stays off.
// A delayed POST / Livewire update stands in for the Aurora resume (measured 17 to 19 s live, docs/notes/cold-start.md).

const TEXT = 'Waking up the database. This can take up to 20 seconds after a quiet spell.';
const hold = (ms: number) => async (route: import('@playwright/test').Route) => {
    if (route.request().method() === 'POST') await new Promise((r) => setTimeout(r, ms));
    await route.continue();
};

test.use({ viewport: { width: 390, height: 844 } });

test('judge sign-up: a slow POST disables the button and shows the waking line without moving it', async ({ page }) => {
    await page.route('**/judge/signup', hold(4000));
    await page.goto('/judge/signup');
    await page.getByLabel('Access code').fill('e2e-access-code');
    await page.getByLabel('Judge name').fill(judgeName());
    await page.getByLabel('Password').fill('correct-horse-9');
    const button = page.getByRole('button', { name: 'Enter the sandbox' });
    await expect(page.locator('[data-wk-wake-line]')).toBeHidden();
    expect((await button.boundingBox())!.height).toBeGreaterThanOrEqual(44);

    await clickAndRecord(button);
    await expect(page).toHaveURL(/console/, { timeout: 15_000 });

    const log = await readLog(page);
    expect(log.disabledAt).not.toBeNull();
    expect(log.disabledAt!).toBeLessThan(500);
    expect(log.lineAt).not.toBeNull();
    expect(log.lineAt!).toBeGreaterThanOrEqual(1400);
    expect(log.lineAt!).toBeLessThan(2500);
    expect(log.atLine).toBe(log.before); // nothing moved under the pointer
    expect(log.font!).toBeGreaterThanOrEqual(12);
    expect(log.live).toBe('polite');
    expect(log.text).toBe(TEXT);
});

test('judge sign-in: the same guard on the plain sign-in form', async ({ page }) => {
    await page.route('**/judge/login', hold(3000));
    await page.goto('/judge/login');
    await page.getByLabel('Judge name').fill('nobody');
    await page.getByLabel('Password').fill('wrong-password-1');
    await clickAndRecord(page.getByRole('button', { name: 'Sign in' }));
    await expect(page.getByRole('alert')).toBeVisible({ timeout: 10_000 }); // the error page came back
    const log = await readLog(page);
    expect(log.disabledAt).not.toBeNull();
    expect(log.lineAt).not.toBeNull();
    expect(log.atLine).toBe(log.before);
    // The answer is a fresh page: the button works again and the line is hidden.
    await expect(page.getByRole('button', { name: 'Sign in' })).toBeEnabled();
    await expect(page.locator('[data-wk-wake-line]')).toBeHidden();
});

for (const [path, name] of [['/sign-in', 'Sign in'], ['/sign-up', 'Sign up']] as const) {
    test(`member ${path}: a slow Livewire update disables the button and shows the line`, async ({ page }) => {
        await page.route('**/livewire*/update', async (route) => {
            await new Promise((r) => setTimeout(r, 3500));
            await route.continue();
        });
        await page.goto(path);
        const line = page.locator('[data-wk-wake-line]');
        await expect(line).toBeHidden();
        if (path === '/sign-up') await page.getByLabel('Your name').fill('Test Person');
        await page.getByLabel('Phone number').fill('08031234567');
        await page.getByLabel(/^Password/).fill('correct-horse-9');
        const submit = page.getByRole('button', { name, exact: true });
        const before = await submit.boundingBox();
        await submit.click();
        await expect(submit).toBeDisabled();
        await expect(line).toBeVisible({ timeout: 3000 });
        await expect(line).toHaveText(TEXT);
        await expect(line).toHaveAttribute('aria-live', 'polite');
        expect(await submit.boundingBox()).toEqual(before);
        await page.screenshot({ path: `../docs/ui/shots/waybill-safe/wake-member${path.replace('/', '-')}-390.png` });
        await expect(line).toBeHidden({ timeout: 10_000 }); // the response came back
    });
}

// The waking state of the plain judge form, drawn in place (a held navigation cannot be screenshotted), at 390 and 360.
for (const width of [390, 360]) {
    test(`judge sign-up waking state at ${width}px: no horizontal scroll, the line fits`, async ({ page }) => {
        await page.setViewportSize({ width, height: 844 });
        await page.goto('/judge/signup');
        const button = page.getByRole('button', { name: 'Enter the sandbox' });
        const before = await button.boundingBox();
        await page.evaluate(() => {
            document.querySelector('form[data-wk-wake] button')!.setAttribute('disabled', '');
            document.querySelector('[data-wk-wake-line]')!.classList.add('wk-wake--on');
        });
        await expect(page.locator('[data-wk-wake-line]')).toBeVisible();
        expect(await button.boundingBox()).toEqual(before);
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
        await button.scrollIntoViewIfNeeded();
        await page.screenshot({ path: `../docs/ui/shots/waybill-safe/wake-judge-signup-${width}.png` });
    });
}

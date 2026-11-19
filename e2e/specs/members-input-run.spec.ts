import { expect, test, type Browser, type Page } from '@playwright/test';
import { apps } from '../playwright.config';
import { artisan } from '../support/app';
import { checkBoth, type Finding } from '../support/ui';
import { desktopPass } from '../support/ui-input-run';

// 18.4 and 18A.1 (R21 to R26, R19.10, R19.11): farmer, mill and driver in three browsers. The farmer signs up, verifies through the
// inbox, chats with the agent, approves; the mill (made by the owner command) dispatches; the driver, who accepted the mill's invite,
// arrives; the farmer's code releases. A second farmer cannot open the order. Account screens are checked at 390px and 360px.

const app = 'input-run';
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');
const stamp = Date.now() % 100_000_000;
let n = 0;
const phone = () => `080${String(stamp + n++).padStart(8, '0')}`;
const password = 'password-one-e2e';

async function person(browser: Browser) {
    const context = await browser.newContext({ baseURL: `http://127.0.0.1:${apps['input-run'].port}` });
    return context.newPage();
}

async function signUp(page: Page, name: string, number: string, findings?: Finding[]) {
    await page.goto('/sign-up');
    if (findings) { await checkBoth(page, app, 'S2-sign-up', findings); await desktopPass(page, app, 'S2-sign-up', findings); }
    await page.getByLabel('Your name').fill(name);
    await page.getByLabel('Phone number').fill(number);
    await page.getByLabel(/^Password/).fill(password);
    await page.getByRole('button', { name: 'Sign up' }).click();
    await page.waitForURL(/verify-phone/);
    if (findings) { await checkBoth(page, app, 'S4-verify-phone', findings); await desktopPass(page, app, 'S4-verify-phone', findings); }
    await page.goto('/inbox');
    const code = /(\d{6})/.exec(await page.locator('.wk-inbox__body').first().innerText())?.[1];
    expect(code, 'a verification code is in the inbox').toBeTruthy();
    await page.goto('/verify-phone');
    await page.getByLabel('6-digit code').fill(code!);
    await page.getByRole('button', { name: 'Verify' }).click();
    await page.waitForURL(/\/orders/);
}

async function signIn(page: Page, number: string) {
    await page.goto('/sign-in');
    await page.getByLabel('Phone number').fill(number);
    await page.getByLabel(/^Password/).fill(password);
    await page.getByRole('button', { name: 'Sign in' }).click();
    await page.waitForURL(/\/orders/);
}

async function savePayout(page: Page, number: string) {
    await page.goto('/profile');
    await page.getByLabel('Bank code').fill('058');
    await page.getByLabel(/^Account number/).fill(number);
    await page.getByRole('button', { name: 'Save payout account' }).click();
    await expect(page.getByText('Saved')).toBeVisible();
}

test('a farmer, a mill and a driver run an order from sign-up to release, and a second farmer is refused', async ({ browser, page: signedOut }) => {
    test.setTimeout(300_000);
    const findings: Finding[] = [];

    await signedOut.goto('/');
    await expect(signedOut.getByRole('link', { name: 'Sign up' }).first()).toBeVisible();
    await checkBoth(signedOut, app, 'L1-landing', findings);
    await signedOut.goto('/sign-in');
    await checkBoth(signedOut, app, 'S3-sign-in', findings);
    // Keyboard only: Tab reaches the phone field, the password field and the Sign in button, each with a visible focus ring.
    await signedOut.goto('/sign-in');
    const reached: string[] = [];
    for (let i = 0; i < 12 && !reached.includes('Sign in'); i++) {
        await signedOut.keyboard.press('Tab');
        const focus = await signedOut.evaluate(() => {
            const el = document.activeElement as HTMLElement;
            return { name: (el.getAttribute('aria-label') ?? el.textContent ?? '').trim().slice(0, 30), outline: getComputedStyle(el).outlineStyle };
        });
        expect(focus.outline, `focus ring on ${focus.name}`).not.toBe('none');
        reached.push(focus.name);
    }
    expect(reached).toContain('Sign in');

    // The owner commands: the live catalog, the mill member and its supplier grant.
    const live = artisan(app, 'inputrun:live');
    const supplier = /supplier:(\d+)\s+Kano Feed Mill/.exec(live)?.[1];
    expect(supplier, 'Kano Feed Mill has a supplier id').toBeTruthy();
    const millPhone = phone();
    artisan(app, 'warden:member', millPhone, 'Kano Mill Staff', `--password=${password}`);
    artisan(app, 'warden:grant', millPhone, 'seller', `--scope=supplier:${supplier}`);

    const farmerPhone = phone();
    const driverPhone = phone();
    const farmer = await person(browser);
    const mill = await person(browser);
    const driver = await person(browser);

    await signUp(farmer, 'Ngozi Eze', farmerPhone, findings);
    await checkBoth(farmer, app, 'O1-my-orders-empty', findings);
    await signIn(mill, millPhone);
    await savePayout(mill, '0123456789');
    await checkBoth(mill, app, 'S5-profile', findings);
    await desktopPass(mill, app, 'S5-profile', findings);
    await signUp(driver, 'Musa Sani', driverPhone);
    await savePayout(driver, '0987654321');

    // Without an accepted driver the mill is not offered: the agent finds nothing to draft.
    await farmer.goto('/chat');
    await expect(farmer.getByText('Sample Feed Mill Catalog').first()).toBeVisible();

    // My drivers: the mill invites the driver by phone; the driver reads it in the inbox and accepts in My orders.
    await mill.goto('/drivers');
    await mill.getByLabel('Driver phone number').fill(driverPhone);
    await mill.getByRole('button', { name: 'Send invite' }).click();
    await expect(mill.getByText('Invited')).toBeVisible();
    await checkBoth(mill, app, 'O3-my-drivers', findings);
    await desktopPass(mill, app, 'O3-my-drivers', findings);
    await driver.goto('/inbox');
    await expect(driver.getByText(/invites you to haul feed/)).toBeVisible();
    await checkBoth(driver, app, 'I1-inbox', findings);
    await desktopPass(driver, app, 'I1-inbox', findings);
    await driver.goto('/orders');
    await driver.getByRole('button', { name: 'Accept' }).click();

    // F1 and F2: the farmer asks, opens the order the agent drafted, approves exactly that
    await farmer.goto('/chat');
    await farmer.getByLabel('What do you need?').fill('10 bags of layer feed under ₦190,000');
    await farmer.getByRole('button', { name: 'Ask the agent' }).click();
    const open = farmer.getByRole('link', { name: 'Open the order' }).last();
    await expect(open).toBeVisible();
    await farmer.goto((await open.getAttribute('href')) as string);
    await farmer.getByRole('button', { name: 'Approve this exact order' }).click();
    await expect(farmer.getByRole('heading', { name: 'Your ₦187,000 is held' })).toBeVisible();

    await farmer.goto('/orders');
    await checkBoth(farmer, app, 'O1-my-orders', findings);
    await desktopPass(farmer, app, 'O1-my-orders', findings);
    const href = (await farmer.locator('a[href*="/orders/"]').first().getAttribute('href')) as string;
    const ref = href.split('/').pop()!;

    // Another farmer sees nothing of it
    const other = await person(browser);
    await signUp(other, 'Bola Ade', phone());
    const refused = await other.goto(`/orders/${ref}`);
    expect(refused?.status()).toBe(404);
    await expect(other.getByText('Kano Feed Mill')).toHaveCount(0);

    // The mill dispatches; the driver arrives
    await mill.goto('/orders');
    await expect(mill.getByText('Feed Mill').first()).toBeVisible();
    await mill.goto(`/orders/${ref}`);
    await expect(mill).toHaveURL(new RegExp(`/orders/${ref}/dispatch`));
    const up = mill.waitForResponse((r) => r.url().includes('upload-file') && r.ok());
    await mill.setInputFiles('#photo', { name: 'ticket.png', mimeType: 'image/png', buffer: png });
    await up;
    await mill.getByLabel(/sealed/i).check();
    await mill.getByLabel(/phone/i).fill('08012345678');
    await mill.getByRole('button', { name: 'Record dispatch' }).click();
    await expect(mill.getByText('The load is on its way')).toBeVisible();
    await driver.goto(`/orders/${ref}`);
    await expect(driver).toHaveURL(new RegExp(`/orders/${ref}/job`));
    await driver.getByRole('button', { name: /Log arrival/ }).click();

    // The farmer's codes; the driver cannot open the farmer's screen
    expect((await driver.goto(`/orders/${ref}/gate`))?.status()).toBe(404);
    await farmer.goto(`/orders/${ref}/gate`);
    await farmer.getByRole('button', { name: 'Show my codes' }).click();
    const cell = farmer.locator('.wk-code-card--release .wk-code-card__cell');
    await expect(cell).toHaveText(/^\d{4}$/);
    const release = (await cell.innerText()).trim();

    await driver.goto(`/orders/${ref}/code`);
    await driver.locator('#code').fill(release);
    await driver.getByRole('button', { name: 'Enter code' }).click();
    await expect(driver.getByText(/Released/)).toBeVisible();

    await farmer.goto('/orders');
    await farmer.getByRole('button', { name: /Finished/ }).click();
    await expect(farmer.getByText('Released')).toBeVisible();

    expect(findings, JSON.stringify(findings, null, 1)).toEqual([]);
});

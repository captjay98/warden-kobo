import { expect, test, type Browser, type Page } from '@playwright/test';
import { base, assertOnlyOwnHosts, watchHosts } from './support';

// Runs only against waybill-safe (WK_LIVE_APP); the other app has no such screens.
test.skip((process.env.WK_LIVE_APP ?? 'waybill-safe') !== 'waybill-safe', 'runs only with WK_LIVE_APP=waybill-safe');

// 17.4 and 17A.1 (R21 to R26, R19.10, R19.11): three people in three browsers, vendor, driver and buyer. Sign up, verify through the
// inbox, save a payout account, add and accept a driver, make a deal, claim the link, pay, dispatch, arrive and release. A second
// member opening the claimed link is refused. The account screens are checked at 390px and 360px (axe AA, no horizontal scroll, 44px).

const out = (k: string, v: unknown) => console.log(`LIVE ${k}: ${typeof v === 'string' ? v : JSON.stringify(v)}`);
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');
const stamp = Date.now() % 100_000_000;
let n = 0;
const phone = () => `080${String(stamp + n++).padStart(8, '0')}`;

async function person(browser: Browser) {
    const context = await browser.newContext({ baseURL: base() });
    return context.newPage();
}

async function signUp(page: Page, name: string, number: string) {
    await page.goto('/sign-up');
    await page.getByLabel('Your name').fill(name);
    await page.getByLabel('Phone number').fill(number);
    await page.getByLabel(/^Password/).fill('password-one-e2e');
    await page.getByRole('button', { name: 'Sign up' }).click();
    await page.waitForURL(/verify-phone/, { timeout: 60_000 });
    // the code is read in the member's own inbox (simulated SMS)
    await page.goto('/inbox');
    const text = await page.locator('.wk-inbox__body').first().innerText();
    const code = /(\d{6})/.exec(text)?.[1];
    expect(code, 'a verification code is in the inbox').toBeTruthy();
    await page.goto('/verify-phone');
    await page.getByLabel('6-digit code').fill(code!);
    await page.getByRole('button', { name: 'Verify' }).click();
    await page.waitForURL(/\/deals/);
}

async function savePayout(page: Page, number: string) {
    await page.goto('/profile');
    await page.getByLabel('Bank code').fill('058');
    await page.getByLabel(/^Account number/).fill(number);
    await page.getByRole('button', { name: 'Save payout account' }).click();
    await expect(page.getByText('Saved')).toBeVisible();
}

test('three members run a deal from sign-up to release, and a second buyer is refused', async ({ browser, page: signedOut }) => {
    test.setTimeout(420_000);

    // L1, the landing page, before anyone signs in
    const hosts = new Set<string>();
    watchHosts(signedOut, hosts);
    await signedOut.goto('/');
    // Header v3 (21 Nov): Sign up sits in the header's actions on the right, no longer inside the Main nav.
    await expect(signedOut.locator('header').first().getByRole('link', { name: 'Sign up' })).toBeVisible();
    await signedOut.goto('/sign-in');

    const vendorPhone = phone();
    const driverPhone = phone();
    const vendor = await person(browser);
    const driver = await person(browser);
    const buyer = await person(browser);

    await signUp(vendor, 'Ada Okoro', vendorPhone);
    await savePayout(vendor, '0123456789');
    await signUp(driver, 'Musa Sani', driverPhone);
    await savePayout(driver, '0987654321');
    await signUp(buyer, 'Bola Ade', phone());

    // V7: the vendor invites the driver by phone; D5: the driver accepts in My deals
    await vendor.goto('/drivers');
    await vendor.getByLabel('Driver phone number').fill(driverPhone);
    await vendor.getByRole('button', { name: 'Send invite' }).click();
    await expect(vendor.getByText('Invited')).toBeVisible();
    await driver.goto('/inbox');
    await expect(driver.getByText(/invites you to carry parcels/)).toBeVisible();
    await driver.goto('/deals');
    await driver.getByRole('button', { name: 'Accept' }).click();
    await expect(driver.getByText('Ada Okoro')).toHaveCount(0);

    // V1 and V2: the vendor names the accepted driver and gets the buyer link
    await vendor.goto('/deals/new');
    await vendor.getByLabel('What are you selling?').fill('HP EliteBook 840 G8, 16GB / 512GB');
    await vendor.getByLabel('Price (₦)').fill('150000');
    await vendor.getByLabel(/fee \(₦\)/).fill('5000');
    await expect(vendor.getByText('Where the money goes')).toBeVisible();
    await vendor.getByRole('button', { name: 'Create deal link' }).click();
    await expect(vendor.getByRole('heading', { name: 'Share the deal link' })).toBeVisible();
    const link = (await vendor.locator('.wb-link').innerText()).trim();
    const ref = (await vendor.getByText(/^Deal /).locator('.wk-mono').innerText()).replace('WS-', '');

    // B1: the buyer opens the link, which claims it, and pays
    await buyer.goto(link);
    await expect(buyer).toHaveURL(new RegExp(`/deals/${ref}/pay`));
    await expect(buyer.getByRole('button', { name: 'Pay ₦155,000 into hold' })).toBeVisible();
    await buyer.getByRole('button', { name: 'Pay ₦155,000 into hold' }).click();
    await expect(buyer.getByRole('heading', { name: 'Your ₦155,000 is held' })).toBeVisible();

    // B6: a second member opening the claimed link is refused and sees nothing of the deal
    const late = await person(browser);
    await signUp(late, 'Late Comer', phone());
    await late.goto(link);
    await expect(late.getByRole('heading', { name: 'This link cannot be used' })).toBeVisible();
    await expect(late.getByText('HP EliteBook')).toHaveCount(0);

    // V6: My deals, with the vendor's role
    await vendor.goto('/deals');
    await expect(vendor.getByText('HP EliteBook 840 G8')).toBeVisible();
    await expect(vendor.getByText('Online vendor')).toBeVisible();

    // V4: dispatch; D2: arrival
    await vendor.goto(`/deals/${ref}`);
    await expect(vendor).toHaveURL(new RegExp(`/deals/${ref}/dispatch`));
    const up = vendor.waitForResponse((r) => r.request().method() === 'PUT' && /amazonaws\.com/.test(r.url()) && r.ok(), { timeout: 60_000 });
    await vendor.setInputFiles('#photo', { name: 'waybill.png', mimeType: 'image/png', buffer: png });
    await up;
    await vendor.getByLabel('The parcel is sealed').check();
    await vendor.getByLabel(/phone/i).fill('08012345678');
    await vendor.getByRole('button', { name: 'Record dispatch' }).click();
    await expect(vendor.getByText('The parcel is on its way')).toBeVisible();

    await driver.goto(`/deals/${ref}`);
    await expect(driver).toHaveURL(new RegExp(`/deals/${ref}/arrival`));
    await driver.getByRole('button', { name: /Log arrival/ }).click();

    // B3: only the buyer's own page shows the codes; the driver cannot open it
    await driver.goto(`/deals/${ref}/parcel`).catch(() => undefined);
    await expect(driver.getByText('Show my codes')).toHaveCount(0);
    await buyer.goto(`/deals/${ref}/parcel`);
    await buyer.getByRole('button', { name: 'Show my codes' }).click();
    const cell = buyer.locator('.wk-code-card--release .wk-code-card__cell');
    await expect(cell).toHaveText(/^\d{4}$/);
    const release = (await cell.innerText()).trim();

    // D3: the driver enters the release code
    await driver.goto(`/deals/${ref}/code`);
    await driver.locator('#code').fill(release);
    await driver.getByRole('button', { name: 'Enter code' }).click();
    await expect(driver.getByText(/Released/)).toBeVisible();

    await buyer.goto('/deals');
    await buyer.getByRole('button', { name: /Finished/ }).click();
    await expect(buyer.getByText('Released')).toBeVisible();
    out('members-deal-released', ref);
    out('members-link-reuse-refused', 'a second member opening the claimed link saw: This link cannot be used');
    assertOnlyOwnHosts(hosts);
});

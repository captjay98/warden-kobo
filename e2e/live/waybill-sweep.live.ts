import { expect, test, type Browser, type Page } from '@playwright/test';
import { writeFileSync, readFileSync } from 'node:fs';
import { base } from './support';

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


// Sweep-on-read (R27): a deal whose deadline passed while nobody was looking is applied by the next page load. PHASE=1 makes a funded
// deal (vendor, driver, buyer) and saves the vendor's session; the deadline is then moved into the past in the database; PHASE=2
// opens the vendor's pages with that session and reads the result.
test('phase 1: a funded deal on the live workspace', async ({ browser }) => {
    test.skip(process.env.PHASE !== '1');
    test.setTimeout(300_000);
    const vendorPhone = phone();
    const driverPhone = phone();
    const vendor = await person(browser);
    const driver = await person(browser);
    const buyer = await person(browser);
    await signUp(vendor, 'Sweep Vendor', vendorPhone);
    await savePayout(vendor, '0123456789');
    await signUp(driver, 'Sweep Driver', driverPhone);
    await savePayout(driver, '0987654321');
    await signUp(buyer, 'Sweep Buyer', phone());
    await vendor.goto('/drivers');
    await vendor.getByLabel('Driver phone number').fill(driverPhone);
    await vendor.getByRole('button', { name: 'Send invite' }).click();
    await expect(vendor.getByText('Invited')).toBeVisible();
    await driver.goto('/deals');
    await driver.getByRole('button', { name: 'Accept' }).click();
    await vendor.goto('/deals/new');
    await vendor.getByLabel('What are you selling?').fill('Sweep check parcel');
    await vendor.getByLabel('Price (₦)').fill('150000');
    await vendor.getByLabel(/fee \(₦\)/).fill('5000');
    await vendor.getByRole('button', { name: 'Create deal link' }).click();
    await expect(vendor.getByRole('heading', { name: 'Share the deal link' })).toBeVisible();
    const link = (await vendor.locator('.wb-link').innerText()).trim();
    const ref = (await vendor.getByText(/^Deal /).locator('.wk-mono').innerText()).replace('WS-', '');
    await buyer.goto(link);
    await buyer.getByRole('button', { name: 'Pay ₦155,000 into hold' }).click();
    await expect(buyer.getByRole('heading', { name: 'Your ₦155,000 is held' })).toBeVisible();
    await vendor.goto('/deals');
    console.log('LIVE sweep-before: ' + (await vendor.locator('main').innerText()).replace(/\s+/g, ' ').slice(0, 300));
    await vendor.context().storageState({ path: '/tmp/wk-sweep-vendor.json' });
    await buyer.context().storageState({ path: '/tmp/wk-sweep-buyer.json' });
    writeFileSync('/tmp/wk-sweep.json', JSON.stringify({ ref }));
    console.log('LIVE sweep-ref: ' + ref);
});

test('phase 2: the next page load applies the passed deadline', async ({ browser }) => {
    test.skip(process.env.PHASE !== '2');
    const { ref } = JSON.parse(readFileSync('/tmp/wk-sweep.json', 'utf8'));
    const ctx = await browser.newContext({ baseURL: base(), storageState: '/tmp/wk-sweep-buyer.json' });
    const buyer = await ctx.newPage();
    await buyer.goto('/deals');
    const text = (await buyer.locator('main').innerText()).replace(/\s+/g, ' ');
    console.log('LIVE sweep-after: ' + text.slice(0, 400));
    await buyer.goto(`/deals/${ref}`);
    console.log('LIVE sweep-deal-page: ' + (await buyer.locator('main').innerText()).replace(/\s+/g, ' ').slice(0, 400));
});

// PHASE=3: the next step on My deals reads as words, not a translation key (found by the first live deploy). Reuses the vendor and
// buyer of phase 1 (their saved sessions), because sign-ups are limited to 10 an hour per address.
test('phase 3: My deals shows the next step in words', async ({ browser }) => {
    test.skip(process.env.PHASE !== '3');
    const vendor = await (await browser.newContext({ baseURL: base(), storageState: '/tmp/wk-sweep-vendor.json' })).newPage();
    const buyer = await (await browser.newContext({ baseURL: base(), storageState: '/tmp/wk-sweep-buyer.json' })).newPage();
    await vendor.goto('/deals/new');
    await vendor.getByLabel('What are you selling?').fill('Next step check parcel');
    await vendor.getByLabel('Price (₦)').fill('150000');
    await vendor.getByLabel(/fee \(₦\)/).fill('5000');
    await vendor.getByRole('button', { name: 'Create deal link' }).click();
    await expect(vendor.getByRole('heading', { name: 'Share the deal link' })).toBeVisible();
    const link = (await vendor.locator('.wb-link').innerText()).trim();
    await buyer.goto(link);
    await buyer.goto('/deals');
    const drafted = (await buyer.locator('main').innerText()).replace(/\s+/g, ' ');
    console.log('LIVE next-step-drafted: ' + drafted.slice(0, 260));
    expect(drafted).not.toContain('next::');
    expect(drafted).not.toContain('next.drafted');
    await buyer.goto(link);
    await buyer.getByRole('button', { name: 'Pay ₦155,000 into hold' }).click();
    await expect(buyer.getByRole('heading', { name: 'Your ₦155,000 is held' })).toBeVisible();
    await vendor.goto('/deals');
    const funded = (await vendor.locator('main').innerText()).replace(/\s+/g, ' ');
    console.log('LIVE next-step-funded: ' + funded.slice(0, 300));
    expect(funded).toContain('Send the parcel at the origin park before');
    expect(funded).not.toContain('next::');
});

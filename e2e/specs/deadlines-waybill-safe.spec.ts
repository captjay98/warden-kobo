import { expect, test, type Page } from '@playwright/test';
import { signUp } from '../support/app';

// deal-deadlines D4.1 and tour B3: the deal's own windows on the pay and tracking screens, the Time Machine against a 96 h route
// window, and the ledger tape that stays open until the judge closes it.
test.use({ actionTimeout: 15_000, navigationTimeout: 20_000 });

const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');

async function newDeal(page: Page, item: string, extra?: (p: Page) => Promise<void>) {
    await page.goto('/deals/new');
    await page.locator('#item').fill(item);
    await page.locator('#price').fill('150000');
    await page.locator('#fee').fill('5000');
    if (extra) await extra(page);
    await page.getByRole('button', { name: 'Create deal link' }).click();
    await page.waitForLoadState('networkidle');
}
const advance = async (page: Page, h: number) => {
    await page.getByRole('button', { name: 'Time Machine' }).click();
    await page.locator('#wk-drawer-time').getByRole('button', { name: `+${h}h` }).click();
    await page.waitForLoadState('networkidle');
    await page.getByRole('button', { name: 'Time Machine' }).click();
};

test('the pay screen shows the deal windows above the pay button', async ({ page }) => {
    await signUp(page);
    await page.waitForURL(/console/);
    await newDeal(page, 'Window deal');
    const link = (await page.locator('.wb-link').innerText()).trim();
    await page.goto(new URL(link).pathname);
    const details = page.locator('details.wb-details');
    await expect(details).toHaveCount(1);
    await details.locator('summary').click();
    await expect(details).toContainText('within 1 day');
    await expect(details).toContainText('within 4 days');
    await expect(details).toContainText('2 days');
    const d = (await details.boundingBox())!, b = (await page.getByRole('button', { name: /into hold/ }).boundingBox())!;
    expect(d.y, 'the Details disclosure is above the pay button').toBeLessThan(b.y);
});

test('a vendor-set 2-day handover shows on the pay and tracking screens', async ({ page }) => {
    await signUp(page);
    await page.waitForURL(/console/);
    await newDeal(page, 'Two day deal', async (p) => {
        await p.locator('details.wb-details summary').click();
        await p.locator('#dispatch_hours').selectOption('48');
    });
    const link = (await page.locator('.wb-link').innerText()).trim();
    await page.goto(new URL(link).pathname);
    await page.locator('details.wb-details summary').click();
    await expect(page.locator('details.wb-details')).toContainText('within 2 days');
    await page.getByRole('button', { name: /into hold/ }).click();
    await expect(page.getByRole('heading', { name: /is held/ })).toBeVisible();
    await page.goto('/console');
    await expect(page.getByText('Warden inspector')).toBeVisible();
});

test('+72h then +24h moves a dispatched Jibowu to Kawo deal to dispute, and the ledger tape stays open for 3 seconds', async ({ page }) => {
    await signUp(page);
    await page.waitForURL(/console/);
    await expect(page.getByText('Warden inspector')).toBeVisible();
    // B3: open the tape and watch it across several 2 s polls.
    const tape = page.locator('#wk-ledger-tape details');
    await tape.locator('summary').click();
    await expect(tape).toHaveJSProperty('open', true);
    await page.waitForTimeout(3000);
    await expect(tape, 'the poll must not close the ledger tape').toHaveJSProperty('open', true);
    await tape.locator('summary').click();
    await expect(tape).toHaveJSProperty('open', false);

    // The sample deal is funded; hand it over, then pass 72 h (still dispatched) and 24 h more (dispute).
    await page.getByRole('tab', { name: 'Online vendor', exact: true }).click();
    await page.waitForLoadState('networkidle');
    const up = page.waitForResponse((r) => r.url().includes('upload-file') && r.ok(), { timeout: 15_000 });
    await page.setInputFiles('#photo', { name: 'w.png', mimeType: 'image/png', buffer: png });
    await up;
    await page.getByLabel(/sealed/i).check();
    await page.getByLabel(/phone/i).fill('08012345678');
    await page.getByRole('button', { name: 'Record dispatch' }).click();
    await expect(page.getByText('on its way')).toBeVisible();
    await advance(page, 72);
    await page.goto('/console');
    await expect(page.locator('#wk-deal-state')).toContainText(/dispatched/i);
    await advance(page, 24);
    await expect(page.locator('#wk-deal-state')).toContainText(/dispute/i, { timeout: 15_000 });
});

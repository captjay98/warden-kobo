import { expect, test } from '@playwright/test';
import { artisan, mcp, signUp, tokenFor } from '../support/app';

// 10B.6 (R20.19, R6.8): a real MCP client drafts, the buyer approves in the UI, the vendor's payout account is swapped
// after approval, the release is blocked, and verify_ledger still passes. The Pest twin is McpEndToEndTest.

const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');

test('draft over MCP, approve in the UI, swap the account, release is blocked, ledger still verifies', async ({ page }) => {
    const judge = await signUp(page);
    await page.waitForLoadState('networkidle');
    const ai = mcp('waybill-safe', tokenFor('waybill-safe', judge));
    expect((await ai.initialize()).status).toBe(200);

    const draft = (await ai.call('draft_deal_link', { item: 'HP EliteBook', price_naira: '150000', carrier_fee_naira: '5000', origin_park: 'jibowu', destination_park: 'kawo' })).data;
    expect(draft.buyer_pays).toBe('₦155,000');

    // The buyer opens the link and approves.
    await page.goto(draft.link);
    await expect(page.getByText('Drafted by your connected AI (Playwright AI)')).toBeVisible();
    await page.getByRole('button', { name: 'Pay ₦155,000 into hold' }).click();
    await expect(page.getByRole('heading', { name: 'Your ₦155,000 is held' })).toBeVisible();

    // The AI can no longer cancel it.
    const cancel = await ai.call('cancel_deal_link', { deal_ref: draft.deal_ref });
    expect(cancel.text).toContain('already approved');

    // Dispatch, then arrival.
    await page.goto(`/deals/${draft.deal_ref}/dispatch`);
    const uploaded = page.waitForResponse((r) => r.url().includes('upload-file') && r.ok());
    await page.setInputFiles('#photo', { name: 'waybill.png', mimeType: 'image/png', buffer: png });
    await uploaded;
    await page.getByLabel('The parcel is sealed').check();
    await page.getByLabel(/phone/i).fill('08012345678');
    await page.getByRole('button', { name: 'Record dispatch' }).click();
    await expect(page.getByText('The parcel is on its way')).toBeVisible();
    await page.goto(`/deals/${draft.deal_ref}/arrival`);
    await page.getByRole('button', { name: /Log arrival/ }).click();
    await expect(page.getByText('Arrival logged')).toBeVisible();

    // The vendor's payout account is swapped after approval.
    const workspace = artisan('waybill-safe', 'tinker', '--execute=echo \\DB::table("users")->where("name", "' + judge + '")->value("workspace_id");');
    artisan('waybill-safe', 'wk:swap-payout', workspace);

    // The buyer reveals the codes and the driver enters the release code.
    await page.goto(`/deals/${draft.deal_ref}/parcel`);
    await page.getByRole('button', { name: 'Show my codes' }).click();
    const cell = page.locator('.wk-code-card--release .wk-code-card__cell');
    await expect(cell).toHaveText(/^\d{4}$/);
    const release = (await cell.innerText()).trim();
    await page.goto(`/deals/${draft.deal_ref}/code`);
    await page.locator('#code').fill(release);
    await page.getByRole('button', { name: 'Enter code' }).click();
    await expect(page.getByText('Nothing was paid out')).toBeVisible();

    // Nothing was paid; the deal is in dispute; the ledger still verifies.
    const status = (await ai.call('get_deal_status', { deal_ref: draft.deal_ref })).data;
    expect(status.state).toBe('disputed_pending_resolution');
    expect(status.payment_blocked).toBe(true);
    const ledger = (await ai.call('verify_ledger', { ref: draft.deal_ref })).data;
    expect(ledger.ok).toBe(true);
    expect(ledger.checks.every((c: { ok: boolean }) => c.ok)).toBe(true);
});

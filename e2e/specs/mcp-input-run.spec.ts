import { expect, test } from '@playwright/test';
import { artisan, mcp, signUp, tokenFor } from '../support/app';

// 11B.5, 11B.6 (R20.17, R20.25, R6.8): a real MCP client drafts, a bearer token plus the approval link can never approve,
// the farmer approves in the UI, the mill's payout account is swapped after approval, the payout is blocked, and
// verify_ledger still passes. The Pest twins are ApprovalRefusesBearerTest and FarmerFlowTest.

const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');

test('draft over MCP, the token cannot approve, the farmer does, a swapped account is blocked, the ledger verifies', async ({ page, browser, baseURL }) => {
    const judge = await signUp(page);
    await page.waitForLoadState('networkidle');
    const token = tokenFor('input-run', judge);
    const ai = mcp('input-run', token);
    expect((await ai.initialize()).status).toBe(200);

    const search = (await ai.call('search_catalog', { query: 'layer feed' })).data;
    const kano = search.items.find((i: any) => i.mill === 'Kano Feed Mill');
    const offers = (await ai.call('compare_offers', { item_query: 'layer feed', qty: 10 })).data.offers;
    expect(offers[0].catalog).toBe('Sample Feed Mill Catalog');
    const draft = (await ai.call('draft_order', { lines: [{ catalog_item_id: kano.catalog_item_id, qty: 10 }], delivery_option: 'standard' })).data;
    expect(draft.order_total).toBe('₦187,000');
    const revised = (await ai.call('revise_order', { order_ref: draft.order_ref, lines: [{ catalog_item_id: kano.catalog_item_id, qty: 10 }], delivery_option: 'standard' })).data;
    expect(revised.fingerprint).not.toBe(draft.fingerprint);
    const link: string = revised.approval_link;

    // Bearer only (no session): sent to sign in. Bearer plus a valid session: refused with 403.
    const anonymous = await browser.newContext();
    const bearerOnly = await anonymous.request.get(link, { headers: { Authorization: `Bearer ${token}` }, maxRedirects: 0 });
    expect([301, 302, 303]).toContain(bearerOnly.status());
    expect(bearerOnly.headers()['location']).toContain('/judge/login');
    await anonymous.close();
    const withSession = await page.request.get(link, { headers: { Authorization: `Bearer ${token}` } });
    expect(withSession.status()).toBe(403);
    expect(await ai.call('get_order_status', { order_ref: revised.order_ref }).then((r) => r.data.state)).toBe('drafted');

    // The old link is dead; the revised one shows the label, the limit meter and the AI line, and the farmer approves.
    await page.goto(draft.approval_link);
    await expect(page.getByRole('button', { name: 'Approve this exact order' })).toHaveCount(0);
    await page.goto(link);
    await expect(page.getByText('Drafted by your connected AI (Playwright AI)')).toBeVisible();
    await expect(page.getByText('Your AI cannot approve, even with the link.')).toBeVisible();
    await expect(page.getByText('₦187,000 of your ₦190,000 limit').first()).toBeVisible();
    await page.getByRole('button', { name: 'Approve this exact order' }).click();
    await expect(page.getByRole('heading', { name: 'Your ₦187,000 is held' })).toBeVisible();

    // The AI can no longer change or cancel it.
    expect((await ai.call('cancel_draft', { order_ref: revised.order_ref })).text).toContain('already approved');

    // Mill dispatches, driver logs arrival.
    await page.goto(`/orders/${revised.order_ref}/dispatch`);
    const uploaded = page.waitForResponse((r) => r.url().includes('upload-file') && r.ok());
    await page.setInputFiles('#photo', { name: 'ticket.png', mimeType: 'image/png', buffer: png });
    await uploaded;
    await page.getByLabel(/sealed/i).check();
    await page.getByLabel(/phone/i).fill('08012345678');
    await page.getByRole('button', { name: 'Record dispatch' }).click();
    await expect(page.getByText('The load is on its way')).toBeVisible();
    await page.goto(`/orders/${revised.order_ref}/job`);
    await page.getByRole('button', { name: /Log arrival/ }).click();
    await expect(page.getByText('Arrival logged')).toBeVisible();

    // The mill's payout account is swapped after approval.
    const workspace = artisan('input-run', 'tinker', '--execute=echo \\DB::table("users")->where("name", "' + judge + '")->value("workspace_id");');
    artisan('input-run', 'wk:swap-payout', workspace);

    // The farmer reveals the codes and the driver enters the release code.
    await page.goto(`/orders/${revised.order_ref}/gate`);
    await page.getByRole('button', { name: 'Show my codes' }).click();
    const cell = page.locator('.wk-code-card--release .wk-code-card__cell');
    await expect(cell).toHaveText(/^\d{4}$/);
    const release = (await cell.innerText()).trim();
    await page.goto(`/orders/${revised.order_ref}/code`);
    await page.locator('#code').fill(release);
    await page.getByRole('button', { name: 'Enter code' }).click();
    await expect(page.getByText('Nothing was paid out')).toBeVisible();

    const status = (await ai.call('get_order_status', { order_ref: revised.order_ref })).data;
    expect(status.state).toBe('disputed_pending_resolution');
    expect(status.payment_blocked).toBe(true);
    const ledger = (await ai.call('verify_ledger', { ref: revised.order_ref })).data;
    expect(ledger.ok).toBe(true);
    expect(ledger.checks.every((c: { ok: boolean }) => c.ok)).toBe(true);
});

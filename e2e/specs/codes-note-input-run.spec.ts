import { expect, test } from '@playwright/test';
import { mcp, signUp, tokenFor } from '../support/app';

// 12A.2 (R19.5, R7.4): reveal the codes as Buyer, switch to Driver, read the note, enter a code, reload and confirm the
// note is gone; the note text is absent from every role view and from a second judge's session.
const app = 'input-run';
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');

test('the buyer\'s codes note lives in the drawer bar, in memory only', async ({ page, browser }) => {
    const judge = await signUp(page);
    await page.waitForLoadState('networkidle');
    const ai = mcp(app, tokenFor(app, judge));
    const kano = (await ai.call('search_catalog', { query: 'layer feed' })).data.items.find((i: any) => i.mill === 'Kano Feed Mill');
    const d = (await ai.call('draft_order', { lines: [{ catalog_item_id: kano.catalog_item_id, qty: 10 }], delivery_option: 'standard' })).data;
    await page.goto(d.approval_link);
    await page.getByRole('button', { name: 'Approve this exact order' }).click();
    await expect(page.getByRole('heading', { name: /is held/ })).toBeVisible();
    await page.goto(`/orders/${d.order_ref}/dispatch`);
    const up = page.waitForResponse((r) => r.url().includes('upload-file') && r.ok());
    await page.setInputFiles('#photo', { name: 'w.png', mimeType: 'image/png', buffer: png });
    await up;
    await page.getByLabel(/sealed/i).check();
    await page.getByLabel(/phone/i).fill('08012345678');
    await page.getByRole('button', { name: 'Record dispatch' }).click();
    await expect(page.getByText('on its way')).toBeVisible();
    await page.goto(`/orders/${d.order_ref}/job`);
    await page.getByRole('button', { name: /Log arrival/ }).click();
    await expect(page.getByText('Arrival logged')).toBeVisible();

    await page.setViewportSize({ width: 1366, height: 768 });
    await page.goto('/console');
    const note = page.locator('#wk-codes-note');
    await expect(note).toBeHidden();

    // Reveal as Buyer: the note shows the same codes, in the drawer bar and not in any role view.
    await page.getByRole('tab', { name: 'Farmer' }).click();
    await page.getByRole('button', { name: 'Show my codes' }).click();
    await expect(note).toBeVisible();
    const release = (await note.locator('b').first().innerText()).trim();
    expect(release).toMatch(/^\d{4}$/);
    expect(await page.locator('#wk-role-view').innerText()).not.toContain('Buyer\'s codes, shown in this browser tab only');

    // Switch to Driver: the note is still there; enter the code; the deal leaves "arrived" and the note clears.
    await page.getByRole('tab', { name: 'Haulage Truck Driver' }).click();
    await expect(note).toBeVisible();
    await page.locator('#code').fill(release);
    await page.getByRole('button', { name: 'Enter code' }).click();
    await expect(note).toBeHidden({ timeout: 10_000 });

    // A reload clears the store, and a second judge never has it.
    await page.reload();
    await expect(page.locator('#wk-codes-note')).toBeHidden();

    // 12A.3 (R19.6b): C3, the SMS inbox, never holds a code; the naira and dollar toggle works on the console. Screenshots for the owner.
    await page.getByRole('button', { name: 'SMS inbox' }).click();
    const inbox = page.locator('#wk-drawer-sms');
    await expect(inbox.getByText('SMS inbox')).toBeVisible();
    expect(await inbox.innerText()).not.toMatch(/\b\d{4}\b/);
    expect(await inbox.innerText()).not.toContain(release);
    await page.screenshot({ path: `../docs/ui/shots/input-run/C3-sms-inbox-1366.png` });
    await page.getByRole('button', { name: /Show dollars/ }).click();
    await expect(page.getByRole('button', { name: /Hide dollars/ })).toBeVisible();
    await expect(page.locator('.wk-money__usd').first()).toBeVisible();
    await page.setViewportSize({ width: 390, height: 844 });
    await page.screenshot({ path: `../docs/ui/shots/input-run/C3-sms-inbox-390.png` });

    const other = await browser.newPage({ baseURL: page.url().split('/console')[0] });
    await signUp(other);
    await other.goto('/console');
    expect(await other.content()).not.toContain(release + '</b>');
    await other.close();
});

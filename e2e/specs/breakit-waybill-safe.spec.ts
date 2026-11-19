import { expect, test } from '@playwright/test';
import { signUp } from '../support/app';
import { assertBreakItSideBySide } from '../support/breakit';

// 13.3, 13.5 (R16.6, design 9): the double release is two plain JSON requests fired together by the browser; they must
// overlap in time, exactly one release succeeds and the other is refused, the naive wallet pays twice. Rows read back.
const app = 'waybill-safe';

test('double release: two parallel requests, one outcome and one refusal; the naive wallet pays twice', async ({ page }) => {
    await signUp(page);
    await page.setViewportSize({ width: 1366, height: 768 });
    await page.goto('/console');
    await page.getByRole('button', { name: 'Break It' }).click();
    await page.getByRole('button', { name: 'Double release' }).click();
    await expect(page.getByText('they overlapped in time')).toBeVisible({ timeout: 20_000 });
    await expect(page.getByText('released').first()).toBeVisible();
    await expect(page.getByText(/refused: /)).toBeVisible();
    await expect(page.getByText(/completed_released/)).toBeVisible();
    // The naive seller wallet was paid twice: 2 x 15,500,000 kobo.
    await expect(page.getByText('31,000,000 kobo').first()).toBeVisible();
});

test('the other three scenarios show the naive and Warden + Kobo columns', async ({ page }) => {
    await signUp(page);
    await page.setViewportSize({ width: 1366, height: 768 });
    await page.goto('/console');
    await page.getByRole('button', { name: 'Break It' }).click();
    await page.getByRole('button', { name: 'Duplicate webhook' }).click();
    await expect(page.getByText('duplicate, ignored')).toBeVisible();
    await page.getByRole('button', { name: 'Price changed after approval' }).click();
    await expect(page.getByText('payload').first()).toBeVisible();
    await page.getByRole('button', { name: 'Payout account swapped after approval' }).click();
    await expect(page.getByText('payout_account').first()).toBeVisible();
    await page.screenshot({ path: `../docs/ui/shots/${app}/C2-break-it-1366.png` });
});

test('Break It is a true side by side in every scenario, the Warden + Kobo column never blank', async ({ page }) => {
    await signUp(page);
    await assertBreakItSideBySide(page, app);
});

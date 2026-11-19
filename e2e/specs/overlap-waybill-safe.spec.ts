import { test } from '@playwright/test';
import { signUp } from '../support/app';
import { assertDrawersDoNotCover } from '../support/overlap';

// Design 12: an open drawer never covers the role tabs, Deal state or Ledger tape, at 1366x768 and at 360px.
for (const [w, h] of [[1366, 768], [360, 800]] as const) {
    test(`drawers do not cover the console cards at ${w}x${h}`, async ({ page }) => {
        await signUp(page);
        await page.setViewportSize({ width: w, height: h });
        await assertDrawersDoNotCover(page, `waybill-safe ${w}x${h}`);
    });
}

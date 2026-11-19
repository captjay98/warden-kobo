import { test } from '@playwright/test';
import { composeAgainstMock } from '../support/compare';

// Side by side, mock beside built screen (gate 10A.7). Run after ui-waybill-safe and members-waybill-safe.
test('compose mock vs built, WaybillSafe', async ({ browser }) => {
    const missing = await composeAgainstMock(browser, 'waybill-safe', [
        ['V1', 'V1-create-deal'], ['V2', 'V2-share-link'], ['V4', 'V4-dispatch-proof'], ['V5', 'V5-collect-or-contest'],
        ['B1', 'B1-approve'], ['B2', 'B2-tracking'], ['B3', 'B3-codes-shown'], ['B4', 'B4-dispute'], ['B5', 'B5-outcome-refunded'],
        ['D1', 'D1-job-card'], ['D2', 'D2-arrival-logged'], ['D3', 'D3-keypad'], ['D4', 'D4-code-accepted'], ['O1', 'O1-return-at-origin'],
        ['R1', 'R1-resolver'], ['S1', 'S1-judge-access'], ['L1', 'L1-landing'], ['M0', 'M0-landing'], ['S2', 'S2-sign-up'], ['S3', 'S3-sign-in'],
        ['S4', 'S4-verify-phone'], ['S5', 'S5-profile'], ['V6', 'V6-my-deals'], ['I1', 'I1-inbox'], ['V7', 'V7-my-drivers'], ['D5', 'D5-driver-invite'], ['B6', 'B6-link-used'],
    ]);
    console.log('no built shot or mock element for: ' + (missing.join(', ') || 'none'));
});

import { test } from '@playwright/test';
import { composeAgainstMock } from '../support/compare';

// Side by side, mock beside built screen (gate 11A.7). Run after ui-input-run and members-input-run.
test('compose mock vs built, InputRun', async ({ browser }) => {
    const missing = await composeAgainstMock(browser, 'input-run', [
        ['F1', 'F1-chat-with-order'], ['F1', 'F1-chat-empty'], ['F1', 'F2-order-approve'], ['F3', 'F3-tracking'], ['F3', 'F3-outcome-released'], ['F4', 'F4-codes-shown'],
        ['F5', 'F5-payment-blocked'], ['F6', 'F6-agent-limit-reached'], ['M1', 'M1-mill-dispatch'], ['M2', 'M2-depot-return'], ['H1', 'H1-job-card'],
        ['A1', 'A1-arbiter'], ['L1', 'L1-landing'], ['M0', 'M0-landing'], ['S2', 'S2-sign-up'], ['S3', 'S3-sign-in'], ['S4', 'S4-verify-phone'],
        ['S5', 'S5-profile'], ['F7', 'O1-my-orders'], ['I1', 'I1-inbox'], ['M3', 'O3-my-drivers'],
    ]);
    console.log('no built shot or mock element for: ' + (missing.join(', ') || 'none'));
});

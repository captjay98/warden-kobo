import { expect, test } from '@playwright/test';
import { judgeSession } from './support';

// Runs only against input-run (WK_LIVE_APP); the other app has no such screens.
test.skip((process.env.WK_LIVE_APP ?? 'waybill-safe') !== 'input-run', 'runs only with WK_LIVE_APP=input-run');

// R18.5: after more than 5 idle minutes the cluster is paused; the first Livewire action shows the waking-up line and then succeeds
// (here a failed sign-in, which reads the database). The page is loaded first, then left alone while Aurora pauses.
test('after Aurora pauses, the first action shows the waking-up line and then answers', async ({ page }) => {
    test.setTimeout(900_000);
    // The waking-up line sits on approve, dispatch, code entry, resolver submit, the agent's send and Break It (10.6d), not on
    // sign-in, so this uses InputRun's agent send as a judge.
    await judgeSession(page);
    await page.goto('/chat');
    const searched = page.getByText('Searched the Sample Feed Mill Catalog');
    const searchedBefore = await searched.count(); // the fixed judge's chat keeps earlier turns
    await page.getByLabel('What do you need?').fill('10 bags of layer feed under ₦190,000');
    await page.waitForTimeout(Number(process.env.WK_LIVE_IDLE_MS ?? 540_000));
    const started = Date.now();
    await page.getByRole('button', { name: 'Ask the agent' }).click();
    const waking = page.getByText(/Waking up the database/);
    await expect(waking.first()).toBeVisible({ timeout: 40_000 });
    console.log(`LIVE waking-line-visible-after-ms: ${Date.now() - started}`);
    await expect(waking.first()).toBeHidden({ timeout: 60_000 });
    console.log(`LIVE action-answered-after-ms: ${Date.now() - started}`);
    await expect(searched.nth(searchedBefore)).toBeVisible({ timeout: 60_000 });
});

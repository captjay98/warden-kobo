import { expect, test } from '@playwright/test';
import { signUp } from '../support/app';

// 10.6d (R18.5): while the database wakes, a slow action says so. A delayed Livewire update stands in for the resume.

test('a slow approval shows the waking-up line, then it goes', async ({ page }) => {
    await signUp(page);
    await page.goto('/deals/new');
    await page.getByLabel('What are you selling?').fill('HP EliteBook 840 G8, 16GB / 512GB');
    await page.getByLabel('Price (₦)').fill('150000');
    await page.getByLabel(/fee \(₦\)/).fill('5000');
    await page.getByRole('button', { name: 'Create deal link' }).click();
    await expect(page.getByRole('heading', { name: 'Share the deal link' })).toBeVisible();
    const link = (await page.locator('.wb-link').innerText()).trim();
    await page.goto(link);

    const waking = page.getByText('Waking up the database');
    await expect(waking).toBeHidden();
    await page.route('**/livewire*/update', async (route) => {
        await new Promise((r) => setTimeout(r, 3000));
        await route.continue();
    });
    await page.getByRole('button', { name: 'Pay ₦155,000 into hold' }).click();
    await expect(waking).toBeVisible({ timeout: 2500 });
    await expect(page.getByRole('heading', { name: 'Your ₦155,000 is held' })).toBeVisible({ timeout: 10_000 });
    await expect(waking).toBeHidden();
});

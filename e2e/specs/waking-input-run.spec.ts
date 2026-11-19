import { expect, test } from '@playwright/test';
import { signUp } from '../support/app';

// 10.6d (R18.5): while the database wakes, a slow action says so. A delayed Livewire update stands in for the resume.

test('a slow order approval shows the waking-up line, then it goes', async ({ page }) => {
    await signUp(page);
    await page.goto('/chat');
    await page.getByLabel(/Ask the agent|What do you need/i).first().fill('10 bags of layer feed under ₦190,000');
    await page.getByRole('button', { name: 'Ask the agent' }).click();
    await expect(page.getByText(/I drafted 10 bags of layer feed from Kano Feed Mill for ₦187,000/)).toBeVisible({ timeout: 30_000 });
    const open = page.getByRole('link', { name: 'Open the order' }).last();
    await page.goto((await open.getAttribute('href')) as string);

    const waking = page.getByText('Waking up the database');
    await expect(waking).toBeHidden();
    await page.route('**/livewire*/update', async (route) => {
        await new Promise((r) => setTimeout(r, 3000));
        await route.continue();
    });
    await page.getByRole('button', { name: 'Approve this exact order' }).click();
    await expect(waking).toBeVisible({ timeout: 2500 });
    await expect(page.getByRole('heading', { name: 'Your ₦187,000 is held' })).toBeVisible({ timeout: 10_000 });
    await expect(waking).toBeHidden();
});

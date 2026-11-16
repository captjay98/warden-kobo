import { defineConfig } from '@playwright/test';

// Checks against a DEPLOYED app (tasks 10.6, 10B.7, 11.7). No local server, no global setup, no database access.
//   WK_LIVE_URL=https://<distribution>.cloudfront.net WK_LIVE_CODE=<judge access code> npx playwright test -c playwright.live.config.ts
// The access code comes from the environment only; nothing here prints it.
export default defineConfig({
    testDir: './live',
    testMatch: '**/*.live.ts',
    timeout: 240_000,
    workers: 1,
    reporter: [['list']],
    use: { baseURL: process.env.WK_LIVE_URL, ignoreHTTPSErrors: false, actionTimeout: 60_000, navigationTimeout: 60_000 },
    expect: { timeout: 30_000 },
});

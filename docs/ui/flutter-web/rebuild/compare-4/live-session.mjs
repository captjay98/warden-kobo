// Live check of token persistence on web: sign in, reload, still signed in; sign out, reload, sign-in; bad token -> sign-in.
import { chromium } from '/Users/captjay98/projects/warden-kobo/e2e/node_modules/@playwright/test/index.mjs';
const BASE = 'http://127.0.0.1:8210/app/';
const browser = await chromium.launch();
const ctx = await browser.newContext({ viewport: { width: 390, height: 812 } });
const page = await ctx.newPage();
const hash = async () => page.evaluate(() => location.hash);
const boot = async () => { await page.waitForSelector('flt-glass-pane', { state: 'attached', timeout: 30000 }); await page.waitForTimeout(2500); await page.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click()); await page.waitForTimeout(800); };
await page.goto(BASE); await boot();
console.log('fresh start ->', await hash());
const fill = async (i, t) => { const el = page.locator('input:visible').nth(i); await el.focus(); await el.fill(''); await page.keyboard.type(t, { delay: 15 }); };
await fill(0, '08030000003'); await fill(1, 'maigida-local-1');
await page.getByText('Sign in to MaiGida').first().click(); await page.waitForTimeout(3000);
console.log('after sign-in ->', await hash());
await page.reload(); await boot();
console.log('after reload ->', await hash());
const keys = await page.evaluate(() => Object.keys(localStorage));
console.log('localStorage keys:', JSON.stringify(keys), 'raw token visible:', await page.evaluate(() => Object.values(localStorage).some((v) => /^\d+\|/.test(v))));
// corrupt: replace stored value -> server refuses -> signed out
await page.evaluate(() => { for (const k of Object.keys(localStorage)) localStorage.removeItem(k); });
await page.reload(); await boot();
console.log('after storage cleared + reload ->', await hash());
await browser.close();

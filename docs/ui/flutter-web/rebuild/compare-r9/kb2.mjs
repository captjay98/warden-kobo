import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';
const OUT = '/Users/captjay98/projects/warden-kobo/docs/ui/flutter-web/rebuild/compare-r9/d/';
const browser = await chromium.launch();
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce', colorScheme: 'light' });
const page = await ctx.newPage();
const hash = () => page.evaluate(() => location.hash);
const go = async (h, w = 2500) => { await page.evaluate((x) => { location.hash = x; }, h); await page.waitForTimeout(w); };
const act = () => page.evaluate(() => { const a = document.activeElement; return a ? `${a.tagName}|${a.getAttribute('role') || ''}|${(a.getAttribute('aria-label') || a.value || '').slice(0, 30)}` : 'none'; });
await page.goto('http://127.0.0.1:8210/app/');
await page.waitForSelector('flt-glass-pane', { state: 'attached' }); await page.waitForTimeout(2500);
await page.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click()); await page.waitForTimeout(800);
await go('#/auth/sign-in');
const f = async (i, t) => { const e = page.locator('input:visible').nth(i); await e.click(); await page.waitForTimeout(300); await page.keyboard.type(t, { delay: 30 }); };
await f(0, '08030000003'); await f(1, 'maigida-local-1');
await page.keyboard.press('Enter'); await page.waitForTimeout(500);
if (await page.getByText('Sign in to MaiGida').count()) await page.getByText('Sign in to MaiGida').first().click();
await page.waitForTimeout(4500);
console.log('landing hash', await hash());
await go('#/today', 3500);
await page.mouse.click(700, 500);
await page.keyboard.press('/'); await page.waitForTimeout(900);
console.log('active after /', await act());
await page.keyboard.type('barn', { delay: 80 }); await page.waitForTimeout(1500);
console.log('active after typing', await act(), 'inputs', await page.locator('input:visible').count(), 'value', await page.locator('input:visible').first().inputValue().catch(() => 'n/a'));
await page.screenshot({ path: OUT + 'kb2-cmd.png' });
await page.keyboard.press('Escape'); await page.waitForTimeout(500);
// click into the Where to? trigger
await page.mouse.click(600, 38); await page.waitForTimeout(900);
await page.keyboard.type('barn', { delay: 80 }); await page.waitForTimeout(1500);
console.log('after click+type value', await page.locator('input:visible').first().inputValue().catch(() => 'n/a'));
await page.screenshot({ path: OUT + 'kb2-cmd-click.png' });
await page.keyboard.press('Escape'); await page.waitForTimeout(500);
// tab stops, distinct labels over 70 tabs from top
await go('#/lettings', 3500);
await page.mouse.click(1200, 500);
const seen = [];
for (let i = 0; i < 70; i++) { await page.keyboard.press('Tab'); await page.waitForTimeout(120); const a = await act(); if (seen[seen.length - 1] !== a) seen.push(a); if (i === 12) await page.screenshot({ path: OUT + 'kb2-focus-12.png' }); }
console.log('tab distinct (lettings):\n' + seen.join('\n'));
// reload detail wait long
await go('#/lettings/MG-KD-7A7B95', 3000);
await page.reload(); await page.waitForSelector('flt-glass-pane', { state: 'attached' }); await page.waitForTimeout(14000);
await page.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click());
await page.screenshot({ path: OUT + 'kb2-reload-14s.png' });
console.log('reload hash', await hash());
await browser.close();

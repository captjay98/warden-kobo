// Fix 10: the 390 phone sign-in page of the live :8210 build, saved to F10_OUT (default .tmp/f10/out/<label>.png).
// Run once before the rebuild (label "old") and once after ("new"), then `cmp` the two files.
import { open, ROOT } from '../fix-9/lib.mjs';
import fs from 'node:fs';

process.env.F9_LIVE = '1';
const label = process.argv[2] || 'new';
const dir = ROOT + '/.tmp/f10/out/';
fs.mkdirSync(dir, { recursive: true });
const { browser, page } = await open({ width: 390, height: 844, phone: true });
await page.goto('http://127.0.0.1:8210/app/');
await page.waitForSelector('flt-glass-pane', { state: 'attached' });
await page.waitForTimeout(2500);
await page.evaluate(() => { location.hash = '#/auth/sign-in'; });
await page.waitForTimeout(3500);
await page.screenshot({ path: dir + `signin390-${label}.png` });
console.log('saved', dir + `signin390-${label}.png`);
await browser.close();

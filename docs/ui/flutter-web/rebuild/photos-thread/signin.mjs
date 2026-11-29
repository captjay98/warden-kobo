// 390 sign-in capture. F9_BUILD=<dir> serves that build by interception; F9_LIVE=1 uses public/app.
import { open } from '../fix-9/lib.mjs';
const out = process.argv[2];
const { browser, page } = await open({ width: 390, height: 844, scheme: 'light', phone: true });
await page.goto('http://127.0.0.1:8210/app/#/auth/sign-in');
await page.waitForSelector('flt-glass-pane', { state: 'attached' });
await page.waitForTimeout(5000);
await page.screenshot({ path: out });
await browser.close();

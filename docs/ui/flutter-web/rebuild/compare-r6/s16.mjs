import { sess, go, shot, browser } from './ui6.mjs';
const ref = process.argv[2];
const p = await sess('08030000005'); await go(p, `#/lettings/${ref}/resolve`, 4000);
await p.mouse.click(335, 576); await p.waitForTimeout(800);
await p.keyboard.press('Meta+A'); await p.keyboard.type('1200000', { delay: 40 }); await p.waitForTimeout(800); await shot(p, '16-alloc-tenant');
await browser.close();

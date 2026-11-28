import { sess, go, shot, kb, browser } from './ui9.mjs';
const p = await sess('08030000003'); await go(p, '#/lettings/new', 4000);
await p.getByText('Landlord Ngozi', { exact: true }).first().click(); await p.waitForTimeout(1500);
const n = await p.locator('input:visible, textarea:visible').count(); console.log('inputs', n);
console.log(await p.evaluate(() => [...document.querySelectorAll('input,textarea')].map((e) => (e.getAttribute('aria-label') || e.placeholder || e.type) + '|' + e.offsetParent).join('\n')));
await kb(p, 0, '1200000'); await p.waitForTimeout(1000); await shot(p, 'form-a');
await p.mouse.move(500, 500); await p.mouse.wheel(0, 900); await p.waitForTimeout(1000); await shot(p, 'form-b');
await browser.close();

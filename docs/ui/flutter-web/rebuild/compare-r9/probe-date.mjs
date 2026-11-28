import { sess, go, shot, kb, browser } from './ui9.mjs';
const p = await sess('08030000003'); await go(p, '#/lettings/new', 4000);
await p.getByText('Landlord Ngozi', { exact: true }).first().click(); await p.waitForTimeout(1200);
await kb(p, 0, '1200000'); await kb(p, 1, '08030000004'); await kb(p, 2, 'Kaduna'); await kb(p, 3, '412 Journey Close'); await kb(p, 4, '08030000001');
await p.mouse.move(500, 500); await p.mouse.wheel(0, 900); await p.waitForTimeout(1000); await p.mouse.click(500, 648); await p.waitForTimeout(1500); await shot(p, 'date-open');
console.log('inputs now', await p.locator('input:visible').count());
await browser.close();

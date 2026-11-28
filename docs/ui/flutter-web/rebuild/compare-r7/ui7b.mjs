import { sess, kb, go, shot, browser } from './ui6.mjs';
const p = await sess('08030000001'); await go(p, '#/explore', 4000);
await p.getByText('Filters').first().click(); await p.waitForTimeout(1500); await shot(p, 'filters-sheet');
console.log('inputs', await p.locator('input:visible, textarea:visible').count());
await kb(p, 0, 'Kad'); await p.waitForTimeout(1500); await shot(p, 'filters-typed');
await browser.close();

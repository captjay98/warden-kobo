import { sess, go, shot, kb, browser } from './ui9.mjs';
const p = await sess('08030000003'); await go(p, '#/post-flat', 4000);
await kb(p, 0, '2-bed flat, Barnawa GRA'); await kb(p, 1, 'Kaduna'); await kb(p, 3, '12 Kachia Road');
await p.getByText('Next: amounts').first().click(); await p.waitForTimeout(1500);
await kb(p, 0, '2500000'); await kb(p, 1, '500000'); await kb(p, 2, '250000'); await kb(p, 3, '375000'); await p.waitForTimeout(1500);
await p.getByText('Next: review').first().click(); await p.waitForTimeout(1500);
await p.getByText('Post my flat').first().click(); await p.waitForTimeout(4000); await shot(p, 'ref-overcap');
console.log('hash', await p.evaluate(() => location.hash));
await browser.close();

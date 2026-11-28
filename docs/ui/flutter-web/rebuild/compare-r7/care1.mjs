import { sess, go, shot, browser } from './ui6.mjs';
const text = (p) => p.evaluate(() => [...new Set([...document.querySelectorAll('flt-semantics')].map((e) => e.getAttribute('aria-label') || e.textContent).filter(Boolean))].join(' | ').slice(0, 900));
const q = await sess('08030000004'); await go(q, '#/settings', 3500);
await q.getByText('Your letting agent').first().click(); await q.waitForTimeout(2500); await shot(q, 'cj-0c-ngozi-sheet');
console.log(await text(q));
await browser.close();

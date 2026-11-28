import { sess, kb, go, shot, browser } from './ui6.mjs';
const txt = (p) => p.evaluate(() => [...new Set([...document.querySelectorAll('flt-semantics')].map((e) => e.getAttribute('aria-label') || e.textContent).filter(Boolean))].join(' | ').slice(0, 1200));
const q = await sess('08030000002'); await go(q, '#/settings', 3500);
await q.getByText('Your letting agent').first().click(); await q.waitForTimeout(2500);
await q.getByText('Accept', { exact: true }).first().click(); await q.waitForTimeout(3000); await shot(q, 'n0c-hauwa-accepted');
console.log('TXT', await txt(q));
await go(q, '#/lettings/new', 3500); await shot(q, 'n1-new-both-links');
console.log('TXT new', await txt(q));
await browser.close();

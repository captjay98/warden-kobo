import { sess, kb, go, shot, browser } from './ui6.mjs';
const txt = (p) => p.evaluate(() => [...new Set([...document.querySelectorAll('flt-semantics')].map((e) => e.getAttribute('aria-label') || e.textContent).filter(Boolean))].join(' | ').slice(0, 1500));
for (const [n, id] of [['agent', 64], ['caretaker', 59], ['caretakerBala', 65], ['landlord', 66]]) {
  const t = await sess('08030000001'); await go(t, `#/explore/${id}`, 4500); await shot(t, `n-flat-${n}`);
  const x = await txt(t); console.log('FLAT', n, id, (x.match(/Listed by[^|]{0,80}/) || [''])[0], '||', (x.match(/(Landlord [^|]{0,60}meter[^|]{0,40})/) || [''])[0]);
  await t.context().close();
}
// refund_due screen 11 as Hauwa
const h = await sess('08030000005'); await go(h, '#/lettings/MG-KD-3EA74D/checkout', 4500); await shot(h, 'n-11-refund'); console.log('REFUND', await txt(h));
await browser.close();

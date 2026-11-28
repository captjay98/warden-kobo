import { sess, kb, go, shot, browser } from './ui6.mjs';
import { call, login, mk } from './api8.mjs';
const txt = (p) => p.evaluate(() => [...new Set([...document.querySelectorAll('flt-semantics')].map((e) => e.getAttribute('aria-label') || e.textContent).filter(Boolean))].join(' | ').slice(0, 1400));
const ref = 'MG-KD-9C073C';
for (const [n, ph] of [['tenant', '08030000001'], ['landlord', '08030000093'], ['caretaker', '08030000002']]) {
  const p = await sess(ph); await go(p, `#/lettings/${ref}/receipt`, 4000); await shot(p, `m-receipt-${n}`); console.log('RECEIPT', n, await txt(p));
  if (n === 'landlord') { await go(p, '#/holds', 3500); await shot(p, 'm-holds-landlord'); console.log('HOLDS landlord', await txt(p)); }
  if (n === 'caretaker') { await go(p, '#/holds', 3500); await shot(p, 'm-holds-caretaker'); console.log('HOLDS caretaker', await txt(p)); }
}
// API refusal for a caretaker fee
const musa = await login('08030000002');
await mk('caretaker-fee-via-api', musa, { agency_fee_minor: 12000000, landlord_phone: '08030000093' });
await mk('caretaker-fee0-via-api', musa, { agency_fee_minor: 0, landlord_phone: '08030000093' });
// Force the 422 into the app by rewriting the POST /lettings response (and /listings is left real)
const q = await sess('08030000002');
await q.route(/\/api\/v1\/lettings$/, (r) => r.request().method() === 'POST' ? r.fulfill({ status: 422, contentType: 'application/json', body: JSON.stringify({ ok: false, error: { code: 'STATE_RULE_VIOLATION', message: 'A caretaker hands over the keys and is not paid an agency fee. Set the fee to ₦0, or ask the landlord to link this person as their agent.', fields: { violations: [{ code: 'caretaker_fee', message: 'A caretaker hands over the keys and is not paid an agency fee. Set the fee to ₦0, or ask the landlord to link this person as their agent.' }] } } }) }) : r.continue());
await go(q, '#/lettings/new', 3500);
await kb(q, 0, '1200000'); await kb(q, 1, '08030000093'); await kb(q, 2, 'Kaduna'); await kb(q, 3, '55 Forced Road'); await kb(q, 4, '08030000001');
await q.mouse.move(200, 500); await q.mouse.wheel(0, 700); await q.waitForTimeout(1200);
await q.mouse.click(195, 656); await q.waitForTimeout(1500); await q.mouse.click(342, 210); await q.waitForTimeout(1000);
await q.keyboard.press('Meta+A'); await q.keyboard.type('01/03/2028', { delay: 30 }); await q.getByText('OK').last().click(); await q.waitForTimeout(1500);
await q.getByText('Send to landlord to lock').last().click(); await q.waitForTimeout(3500); await shot(q, 'm-422-forced'); console.log('422 TXT', await txt(q));
await browser.close();

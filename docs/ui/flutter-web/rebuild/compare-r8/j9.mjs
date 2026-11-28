import { sess, kb, go, shot, browser } from './ui6.mjs';
const txt = (p) => p.evaluate(() => [...new Set([...document.querySelectorAll('flt-semantics')].map((e) => e.getAttribute('aria-label') || e.textContent).filter(Boolean))].join(' | ').slice(0, 900));
const b = await sess('08030000003'); await go(b, '#/lettings/new', 4000); await kb(b, 0, '1200000'); await b.waitForTimeout(800);
await shot(b, 'n-bala-0'); console.log('0', (await txt(b)).slice(0, 500));
await b.getByText('Landlord Musa', { exact: true }).first().click(); await b.waitForTimeout(1500); await shot(b, 'n-bala-musa'); console.log('MUSA', (await txt(b)).slice(0, 600));
await b.getByText('Landlord Ngozi', { exact: true }).first().click(); await b.waitForTimeout(1500); await shot(b, 'n-bala-ngozi'); console.log('NGOZI', (await txt(b)).slice(0, 600));
// refusal when nothing picked
await kb(b, 1, '08030000004'); await kb(b, 2, 'Kaduna'); await kb(b, 3, '12 Pick Close'); await kb(b, 4, '08030000001');
const s = await sess('08030000003'); await go(s, '#/settings', 3500); await s.getByText('Your letting agent').first().click(); await s.waitForTimeout(2500); await shot(s, 'n-bala-settings'); console.log('BALA SETTINGS', await txt(s));
const n = await sess('08030000004'); await go(n, '#/settings', 3500); await n.getByText('Your letting agent').first().click(); await n.waitForTimeout(2500); await shot(n, 'n-ngozi-settings'); console.log('NGOZI SETTINGS', await txt(n));
await browser.close();

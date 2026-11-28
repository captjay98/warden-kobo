// Round 7 on-screen checks. Usage: node ui7.mjs <chunk> [args]
import { sess, kb, go, shot, browser } from './ui6.mjs';
const chunk = process.argv[2];
const arg = process.argv.slice(3);
const T = async (name, f) => { try { await f(); } catch (e) { console.log('FAIL', name, String(e).split('\n')[0]); } };
const text = (p) => p.evaluate(() => [...document.querySelectorAll('flt-semantics')].map((e) => e.getAttribute('aria-label') || e.textContent).filter(Boolean).join(' | ').slice(0, 1500));

if (chunk === 'flat') { // arg: landlordId agentId caretakerId
  const names = ['landlord', 'agent', 'caretaker'];
  for (let i = 0; i < 3; i++) await T('flat' + i, async () => { const p = await sess('08030000001'); await go(p, `#/explore/${arg[i]}`, 4000); await shot(p, `flat-${names[i]}`); console.log(names[i], (await text(p)).slice(0, 700)); });
}
if (chunk === 'rows') {
  for (const [n, ph] of [['tenant', '08030000001'], ['landlord', '08030000002'], ['agent', '08030000003']]) await T(n, async () => { const p = await sess(ph); await go(p, '#/holds', 4000); await shot(p, `rows-${n}`); console.log(n, await text(p)); });
}
if (chunk === 'date') {
  await T('date', async () => {
    const p = await sess('08030000003'); await go(p, '#/lettings/new', 3500);
    await kb(p, 0, '1200000'); await kb(p, 1, '08030000002'); await kb(p, 2, 'Kaduna'); await kb(p, 3, '5 Date Close'); await kb(p, 4, '08030000001');
    await p.mouse.move(200, 500); await p.mouse.wheel(0, 700); await p.waitForTimeout(1200);
    await p.mouse.click(195, 656); await p.waitForTimeout(1500); await shot(p, 'date-picker');
    await p.mouse.click(342, 210); await p.waitForTimeout(1000);
    await p.keyboard.press('Meta+A'); await p.keyboard.type('04/05/2027', { delay: 30 }); await p.waitForTimeout(500); await shot(p, 'date-typed');
    await p.getByText('OK').last().click(); await p.waitForTimeout(1500); await shot(p, 'date-chosen');
    console.log(await text(p));
  });
}
if (chunk === 'care') {
  await T('sheet', async () => {
    const p = await sess('08030000004'); await go(p, '#/settings', 3000);
    await p.getByText('Your letting agent').first().click(); await p.waitForTimeout(2000);
    await p.getByText('Caretaker', { exact: true }).first().click(); await p.waitForTimeout(1200); await shot(p, 'caretaker-sheet');
  });
  await T('explore', async () => {
    const p = await sess('08030000001'); await go(p, '#/explore', 4000); await shot(p, 'explore-nokb');
    const inp = p.locator('input:visible, textarea:visible'); console.log('inputs', await inp.count());
    await inp.first().click(); await p.waitForTimeout(1500); await shot(p, 'explore-kb');
  });
  await T('signin', async () => {
    const ctx = await browser.newContext({ viewport: { width: 390, height: 812 }, reducedMotion: 'reduce' }); const p = await ctx.newPage();
    await p.goto('http://127.0.0.1:8210/app/'); await p.waitForSelector('flt-glass-pane', { state: 'attached' }); await p.waitForTimeout(2500);
    await p.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click()); await go(p, '#/auth/sign-in', 2500); await shot(p, 'signin'); console.log(await text(p));
  });
}
await browser.close();

// Round 6 on-screen checks. Usage: node ui6.mjs <chunk> [args]. Real signed-in sessions, keyboard input (select-all then type).
import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';
const B = 'http://127.0.0.1:8210/app/', OUT = new URL('.', import.meta.url).pathname;
const browser = await chromium.launch();
export async function sess(phone, { block } = {}) {
  const ctx = await browser.newContext({ viewport: { width: 390, height: 812 }, deviceScaleFactor: 1, reducedMotion: 'reduce' });
  const p = await ctx.newPage();
  if (block) await p.route(block, (r) => r.abort());
  await p.goto(B); await p.waitForSelector('flt-glass-pane', { state: 'attached' }); await p.waitForTimeout(2500);
  await p.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click()); await p.waitForTimeout(800);
  await p.evaluate(() => { location.hash = '#/auth/sign-in'; }); await p.waitForTimeout(2000);
  await kb(p, 0, phone); await kb(p, 1, 'maigida-local-1');
  await p.getByText('Sign in to MaiGida').first().click(); await p.waitForTimeout(2500);
  return p;
}
export async function kb(p, i, text) { // select-all then type, like a person
  const e = p.locator('input:visible, textarea:visible').nth(i);
  await e.click(); await p.waitForTimeout(500); await p.keyboard.press('Meta+A'); await p.keyboard.press('Backspace'); await p.keyboard.type(text, { delay: 25 });
}
export const go = async (p, h, w = 3000) => { await p.evaluate((x) => { location.hash = x; }, h); await p.waitForTimeout(w); };
export const shot = async (p, n, w = 1200) => { await p.mouse.move(2, 2); await p.waitForTimeout(w); await p.screenshot({ path: `${OUT}v-${n}.png` }); console.log('shot', n); };
export const inputs = (p) => p.locator('input:visible, textarea:visible').count();
export { browser };
const chunk = process.argv[2];
const arg = process.argv.slice(3);
const T = async (name, f) => { try { await f(); } catch (e) { console.log('FAIL', name, String(e).split('\n')[0]); } };
if (chunk === '1') {
  await T('04', async () => {
    const p = await sess('08030000005'); await go(p, '#/verify/bank');
    await p.getByText('Access Bank', { exact: true }).first().click(); await p.waitForTimeout(500);
    await kb(p, 0, '0041928821'); await p.waitForTimeout(3000); await shot(p, '04-picked');
    await p.getByText('Save verified bank account').first().click(); await p.waitForTimeout(3000); await shot(p, '04-saved');
    await go(p, '#/settings'); await shot(p, '04-settings');
  });
  await T('11p', async () => { const p = await sess('08030000001'); await go(p, `#/lettings/${arg[0]}/checkout`, 4000); await shot(p, '11-part'); });
  await T('11r', async () => { const p = await sess('08030000005'); await go(p, `#/lettings/${arg[1]}/checkout`, 4000); await shot(p, '11-refund'); await go(p, '#/holds', 4000); await shot(p, '11-refund-holds'); });
}
if (chunk === '2') {
  await T('16', async () => {
    const p = await sess('08030000005'); await go(p, `#/lettings/${arg[0]}/resolve`, 4000); await shot(p, '16-initial');
    console.log('inputs', await inputs(p));
    await kb(p, 0, '1200000'); await p.waitForTimeout(800); await shot(p, '16-typed');
  });
}
if (chunk === '3') {
  await T('11p', async () => { const p = await sess('08030000001'); await go(p, `#/lettings/${arg[0]}/checkout`, 4000); await shot(p, '11-part'); await go(p, `#/lettings/${arg[0]}/deed`, 4000); await shot(p, '10-deed-part'); });
}
if (chunk === '4') {
  await T('E3', async () => {
    const p = await sess('08030000001'); await go(p, '#/explore', 4000); await shot(p, 'E1-explore');
    await p.getByText('Filters').first().click(); await p.waitForTimeout(1500); await shot(p, 'E2-sheet');
    await kb(p, 0, 'Zzzzville'); await p.waitForTimeout(2500); await shot(p, 'E2-sheet-typed');
    await p.getByText(/^Show/).last().click(); await p.waitForTimeout(2500); await shot(p, 'E3-empty');
  });
  await T('post', async () => {
    const p = await sess('08030000003'); await go(p, '#/explore/post', 3000); await shot(p, 'P1-post');
    const n = await inputs(p); console.log('post inputs', n);
    const vals = async () => p.locator('input:visible, textarea:visible').evaluateAll((els) => els.map((e) => e.value));
    await kb(p, 0, 'R6 typed test flat'); await kb(p, 1, 'Kaduna'); await kb(p, 3, '14 Test Road'); await kb(p, 5, '2');
    // the digit-concatenation check: rent field, real keys
    const ri = 6;
    await kb(p, ri, '2000000'); console.log('rent after 2000000       =', (await vals())[ri]);
    await kb(p, ri, '1200000'); console.log('rent after select-all+1200000 =', (await vals())[ri]);
    const e = p.locator('input:visible, textarea:visible').nth(ri);
    await e.click(); await p.waitForTimeout(300);
    for (let i = 0; i < 12; i++) await p.keyboard.press('Backspace');
    console.log('rent after 12 backspaces =', JSON.stringify((await vals())[ri]));
    await p.keyboard.type('1200000', { delay: 25 }); console.log('rent after retype        =', (await vals())[ri]);
    await p.keyboard.press('Meta+A'); await p.keyboard.press('Delete'); await p.keyboard.type('90000', { delay: 25 }); console.log('rent after Meta+A Delete 90000 =', (await vals())[ri]);
    await kb(p, 7, '120000'); console.log('agency =', (await vals())[7]);
    await kb(p, ri, '1200000'); await kb(p, 8, '0'); await kb(p, 9, '0');
    console.log('all =', JSON.stringify(await vals()));
    await shot(p, 'P2-filled');
    await p.getByText('Post my flat').last().click(); await p.waitForTimeout(4000); await shot(p, 'P3-posted');
  });
  await T('caretaker', async () => {
    const p = await sess('08030000004'); await go(p, '#/settings', 3000);
    await p.getByText('Your letting agent').first().click(); await p.waitForTimeout(2000); await shot(p, 'caretaker-1');
    await p.getByText('Caretaker', { exact: true }).first().click(); await p.waitForTimeout(1200); await shot(p, 'caretaker-2');
  });
  await T('error', async () => {
    const p = await sess('08030000001', { block: /\/api\/v1\/lettings(\?.*)?$/ }); await go(p, '#/holds', 4000); await shot(p, 'holds-error');
  });
  await T('sheets', async () => {
    const p = await sess('08030000005'); await go(p, '#/verify/bank', 3000);
    await p.getByText('More banks').first().click(); await p.waitForTimeout(2000); await shot(p, 'sheet-banks');
    const p2 = await sess('08030000003'); await go(p2, '#/check', 3000);
    await p2.getByText('More states').first().click(); await p2.waitForTimeout(2000); await shot(p2, 'sheet-states');
  });
  await T('locked', async () => {
    const p = await sess('08030000001'); await go(p, `#/explore/${arg[0]}`, 4000); await shot(p, 'flat-detail-locked');
    await go(p, `#/explore/${arg[1]}`, 4000); await shot(p, 'flat-detail-other');
  });
}
if (chunk === '5') {
  await T('lock', async () => {
    const p = await sess(arg[1] ?? '08030000001'); await go(p, `#/explore/${arg[0]}`, 4000);
    await p.getByText('One-tap lock this flat').first().click(); await p.waitForTimeout(4000); await shot(p, 'flat-after-lock');
  });
}
if (/^\d$/.test(chunk ?? '')) await browser.close();

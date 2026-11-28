// N1: the "Where to?" bar takes typed text from the keyboard, in a real browser.
import { open, signIn, go, act, OUT } from './lib.mjs';
const { browser, page } = await open();
await signIn(page);
await go(page, '#/today', 3500);
const val = () => page.locator('input:visible').first().inputValue().catch(() => 'n/a');
let fail = 0;
const check = (n, ok, x) => { console.log(ok ? 'PASS' : 'FAIL', n, x ?? ''); if (!ok) fail++; };

await page.mouse.click(700, 500);
await page.keyboard.press('/'); await page.waitForTimeout(900);
console.log('active after /', await act(page));
await page.keyboard.type('sett', { delay: 80 }); await page.waitForTimeout(1200);
check('slash then type', (await val()) === 'sett', await val());
await page.screenshot({ path: OUT + 'cmd-slash.png' });
await page.keyboard.press('Enter'); await page.waitForTimeout(2500);
check('Enter goes to settings', (await page.evaluate(() => location.hash)).includes('/settings'), await page.evaluate(() => location.hash));

await go(page, '#/today', 3000);
await page.keyboard.press('Control+k'); await page.waitForTimeout(900);
await page.keyboard.type('inb', { delay: 80 }); await page.waitForTimeout(1000);
check('ctrl+k then type', (await val()) === 'inb', await val());
await page.keyboard.press('Escape'); await page.waitForTimeout(700);
check('escape closes', (await page.locator('input:visible').count()) === 0);
await page.keyboard.press('Control+k'); await page.waitForTimeout(900);
await page.keyboard.type('exp', { delay: 80 }); await page.waitForTimeout(800);
await page.keyboard.press('ArrowDown'); await page.keyboard.press('ArrowDown'); await page.keyboard.press('Enter'); await page.waitForTimeout(2500);
console.log('after arrows+Enter hash', await page.evaluate(() => location.hash));
check('arrows+Enter navigates', (await page.evaluate(() => location.hash)).includes('explore'));

await go(page, '#/today', 3000);
await page.mouse.click(600, 38); await page.waitForTimeout(900);
await page.keyboard.type('lett', { delay: 80 }); await page.waitForTimeout(1000);
check('click trigger then type', (await val()) === 'lett', await val());
await page.screenshot({ path: OUT + 'cmd-click.png' });
await browser.close();
process.exit(fail ? 1 : 0);

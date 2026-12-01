// Fix 10 captures on the live :8210 build at 390: carrier adds a photo and confirms the keys, then the tenant sees
// the arrival question, the evidence and the inbox notice, then taps Keys received. Light and dark.
// Uses the dev letting in F10_REF (must be "dispatched" for the carrier part). Writes PNGs next to this file.
import { open, signIn, go, ROOT } from '../fix-9/lib.mjs';

process.env.F9_LIVE = '1';
const REF = process.env.F10_REF || 'MG-KD-F71B9D';
const scheme = process.argv[2] || 'light';
const part = process.argv[3] || 'carrier';
const OUTD = ROOT + '/docs/ui/flutter-web/rebuild/fix-10/';
const JPG = ROOT + '/docs/ui/shots/qa-sheets/waybill-safe-360-4.jpg';
const shot = (page, n) => page.screenshot({ path: OUTD + `${n}-${scheme}.png` });
const tapText = async (page, t) => { await page.getByText(t, { exact: false }).first().click(); await page.waitForTimeout(1500); };

const { browser, page } = await open({ width: 390, height: 844, scheme, phone: true });
if (part === 'carrier') {
  await signIn(page, '08030000003');
  await go(page, `#/lettings/${REF}/keypad`, 5000);
  await shot(page, 'carrier-keys-here');
  const chooser = page.waitForEvent('filechooser', { timeout: 8000 }).catch(() => null);
  await tapText(page, 'Add a photo (optional)');
  const fc = await chooser;
  if (fc) { await fc.setFiles(JPG); await page.waitForTimeout(2000); console.log('file chosen'); } else console.log('NO FILE CHOOSER');
  await shot(page, 'carrier-photo-added');
  if (process.argv[4] === 'send') { await tapText(page, 'The keys are at the flat'); await page.waitForTimeout(3000); await shot(page, 'carrier-sent'); }
}
if (part === 'tenant') {
  await signIn(page, '08030000001');
  await go(page, '#/inbox', 5000);
  await shot(page, 'tenant-inbox');
  await go(page, `#/lettings/${REF}/codes`, 6000);
  await shot(page, 'tenant-arrival-question');
  if (process.argv[4] === 'confirm') { await tapText(page, 'Keys received'); await page.waitForTimeout(3000); await shot(page, 'tenant-after-keys-received'); }
}
if (part === 'resolver') {
  await signIn(page, '08030000005');
  await go(page, '#/lettings/MG-KD-00D063/resolve', 6000);
  await shot(page, 'resolver');
}
if (part === 'date') {
  await signIn(page, '08030000003');
  await go(page, '#/lettings/new', 5000);
  await tapText(page, 'Pick the date');
  await shot(page, 'date-picker');
}
console.log(part, scheme, 'hash', await page.evaluate(() => location.hash));
await browser.close();

// Closing fixes on the live :8210 build at 390 (one run per part):
//   node video.mjs carrier [REF]  landlord marks the flat ready (API), carrier adds a video in the app and confirms the keys
//   node video.mjs tenant  [REF]  tenant opens the inbox (B5 words, B1 times) and the letting's keys screen (video card) and timeline
// Writes PNGs to .tmp/closing/out/. Prints refs, texts and times; never a code, token or invite link.
import { open, signIn, go, ROOT } from '../fix-9/lib.mjs';
import { call, login } from '../fix-7-flutter/api.mjs';
import fs from 'node:fs';

process.env.F9_LIVE = '1';
const part = process.argv[2] || 'carrier';
const REF = process.argv[3] || 'MG-KD-5C840A';
const OUT = ROOT + '/.tmp/closing/out/';
fs.mkdirSync(OUT, { recursive: true });
const MP4 = ROOT + '/.tmp/closing/keys.mp4';
const lagosNow = () => new Date().toLocaleTimeString('en-GB', { timeZone: 'Africa/Lagos', hour: '2-digit', minute: '2-digit' });
const tapText = async (page, t) => { await page.getByText(t, { exact: false }).first().click(); await page.waitForTimeout(1500); };
const texts = (page) => page.evaluate(() => [...document.querySelectorAll('flt-semantics')].map((e) => (e.getAttribute('aria-label') || e.textContent || '').trim()).filter(Boolean));

const { browser, page } = await open({ width: 390, height: 844, phone: true });
if (part === 'carrier') {
  const ll = await login('08030000002');
  const r = await call('POST', `/lettings/${REF}/flat-ready`, ll, {});
  console.log('flat-ready', r.s, 'lagos clock', lagosNow());
  await signIn(page, '08030000003');
  await go(page, `#/lettings/${REF}/keypad`, 5000);
  await page.screenshot({ path: OUT + 'carrier-before.png' });
  const chooser = page.waitForEvent('filechooser', { timeout: 8000 }).catch(() => null);
  await tapText(page, 'Add a video');
  const fc = await chooser;
  if (fc) { await fc.setFiles(MP4); await page.waitForTimeout(2000); console.log('video chosen'); } else console.log('NO FILE CHOOSER');
  await page.screenshot({ path: OUT + 'carrier-video-added.png' });
  await tapText(page, 'The keys are at the flat');
  await page.waitForTimeout(3500);
  await page.screenshot({ path: OUT + 'carrier-sent.png' });
  const t = await login('08030000001');
  const v = (await call('GET', `/lettings/${REF}`, t)).j?.data;
  console.log('server: state', v?.deal_state, 'evidence', JSON.stringify({ kind: v?.arrival?.evidence?.kind, purpose: v?.arrival?.evidence?.purpose }), 'lagos clock', lagosNow());
}
if (part === 'tenant') {
  await signIn(page, '08030000001');
  await go(page, '#/inbox', 5000);
  await page.screenshot({ path: OUT + 'tenant-inbox.png' });
  console.log('inbox texts', JSON.stringify((await texts(page)).slice(0, 14)));
  await go(page, `#/lettings/${REF}/codes`, 6000);
  await page.screenshot({ path: OUT + 'tenant-keys.png', fullPage: false });
  console.log('keys texts', JSON.stringify((await texts(page)).filter((s) => /video|location|Keys/i.test(s))));
  const dl = page.waitForEvent('download', { timeout: 8000 }).catch(() => null);
  await page.getByText('Open the video', { exact: false }).first().click().catch(() => console.log('NO OPEN BUTTON'));
  const d = await dl;
  console.log('open video ->', d ? 'download ' + d.suggestedFilename() : 'no download');
  console.log('lagos clock', lagosNow());
}
await browser.close();

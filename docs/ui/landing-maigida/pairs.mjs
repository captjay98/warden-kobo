// Renders the approved mock and the MaiGida port at 1440 and 390, one shot per section, then a side-by-side
// pair (mock left, port right) and a pixel-difference percentage per pair. Output: docs/ui/landing-maigida/pairs/.
// Usage: node docs/ui/landing-maigida/pairs.mjs  (mock on :8212, port on :8211)
import { chromium } from '../../../e2e/node_modules/playwright/index.mjs';
import { writeFileSync } from 'node:fs';

const OUT = new URL('./pairs/', import.meta.url).pathname;
const MOCK = 'http://127.0.0.1:8212/index.html';
const PORT = 'http://127.0.0.1:8211/';
const SECTIONS = [
  ['nav', 'header.nav'], ['hero', 'section.hero'], ['workbench', '#workbench'], ['rules', '#rules'],
  ['heist', '#heist'], ['flow', '#flow'], ['closing', 'footer.closing'],
];

const browser = await chromium.launch();
const results = [];
async function shots(url, width) {
  const page = await browser.newPage({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
  await page.goto(url, { waitUntil: 'networkidle' });
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(2800); // mo-safe lands at 2.5 s
  const out = {};
  for (const [name, sel] of SECTIONS) {
    const el = page.locator(sel).first();
    out[name] = (await el.count()) ? await el.screenshot({ animations: 'disabled' }) : null;
  }
  const full = await page.screenshot({ fullPage: true });
  await page.close();
  return { out, full };
}

for (const width of [1440, 390]) {
  const a = await shots(MOCK, width);
  const b = await shots(PORT, width);
  writeFileSync(`${OUT}${width}-full-mock.png`, a.full);
  writeFileSync(`${OUT}${width}-full-port.png`, b.full);
  for (const [name] of SECTIONS) {
    const ma = a.out[name], pb = b.out[name];
    if (!ma || !pb) { results.push({ width, name, missing: !ma ? 'mock' : 'port' }); continue; }
    const page = await browser.newPage({ viewport: { width: width * 2 + 24, height: 600 } });
    const uri = buf => 'data:image/png;base64,' + buf.toString('base64');
    await page.setContent(`<body style="margin:0;background:#888;display:flex;gap:24px;align-items:flex-start">
      <img id=a src="${uri(ma)}"><img id=b src="${uri(pb)}"></body>`);
    await page.waitForFunction(() => [...document.images].every(i => i.complete));
    const diff = await page.evaluate(() => {
      const [a, b] = [...document.images];
      const w = Math.max(a.naturalWidth, b.naturalWidth), h = Math.max(a.naturalHeight, b.naturalHeight);
      const px = img => { const c = document.createElement('canvas'); c.width = w; c.height = h; const x = c.getContext('2d'); x.drawImage(img, 0, 0); return x.getImageData(0, 0, w, h).data; };
      const pa = px(a), pb = px(b); let d = 0;
      for (let i = 0; i < pa.length; i += 4) {
        if (Math.abs(pa[i] - pb[i]) + Math.abs(pa[i + 1] - pb[i + 1]) + Math.abs(pa[i + 2] - pb[i + 2]) > 48) d++;
      }
      return { mock: [a.naturalWidth, a.naturalHeight], port: [b.naturalWidth, b.naturalHeight], pct: +(100 * d / (w * h)).toFixed(2) };
    });
    await page.locator('body').screenshot({ path: `${OUT}${width}-${name}.png` });
    await page.close();
    results.push({ width, name, ...diff });
  }
}
await browser.close();
writeFileSync(`${OUT}results.json`, JSON.stringify(results, null, 2));
console.log(JSON.stringify(results));

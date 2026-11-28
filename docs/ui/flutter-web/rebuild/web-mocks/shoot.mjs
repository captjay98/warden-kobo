// Screenshots every [data-shot] frame of docs/ui/mocks/mai-gida-web.html. Run: node shoot.mjs
import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';
import { fileURLToPath } from 'node:url';
import path from 'node:path';
const here = path.dirname(fileURLToPath(import.meta.url));
const html = path.resolve(here, '../../../mocks/mai-gida-web.html');
const b = await chromium.launch();
const p = await b.newPage({ viewport: { width: 1600, height: 1000 } });
const errs = [];
p.on('pageerror', e => errs.push(String(e)));
p.on('console', m => { if (m.type() === 'error') errs.push(m.text()); });
await p.goto('file://' + html);
await p.evaluate(() => document.fonts.ready);
const ids = await p.$$eval('[data-shot]', els => els.map(e => e.dataset.shot));
console.log('frames', ids.length);
for (const id of ids) {
  await p.locator(`[data-shot="${id}"] .win`).screenshot({ path: path.join(here, id + '.png') });
  console.log('shot', id);
}
// overflow audit: any element in a window wider than its window or clipped text boxes
const ov = await p.evaluate(() => [...document.querySelectorAll('.win')].map(w => {
  const r = w.getBoundingClientRect(); const bad = [];
  w.querySelectorAll('*').forEach(e => { const q = e.getBoundingClientRect(); if (q.width && q.right > r.right + 1) bad.push(e.className + ':' + Math.round(q.right - r.right)); });
  return [w.parentElement.dataset.shot, bad.slice(0, 4)];
}).filter(x => x[1].length));
console.log('overflow', JSON.stringify(ov));
console.log('errors', JSON.stringify(errs));
await b.close();

// Ink extents of dark-ish text in a band: node bbox.mjs name x0 y0 x1 y1 [name2 ...]  (mock-NN / app-NN)
import { chromium } from '/Users/captjay98/projects/warden-kobo/e2e/node_modules/@playwright/test/index.mjs';
import { readFileSync } from 'node:fs';
const OUT = new URL('.', import.meta.url).pathname;
const [,, ...a] = process.argv;
const browser = await chromium.launch(); const page = await browser.newPage();
await page.setContent('<canvas id=c></canvas>');
const jobs = []; for (let i = 0; i < a.length; i += 5) jobs.push({ n: a[i], b: a.slice(i + 1, i + 5).map(Number) });
for (const j of jobs) {
  const s = readFileSync(`${OUT}${j.n}.png`).toString('base64');
  const r = await page.evaluate(async ([s, b]) => {
    const img = await new Promise((r) => { const i = new Image(); i.onload = () => r(i); i.src = 'data:image/png;base64,' + s; });
    const c = document.getElementById('c'); c.width = 390; c.height = 812; const g = c.getContext('2d'); g.drawImage(img, 0, 0);
    const d = g.getImageData(0, 0, 390, 812).data; let x0 = 999, x1 = -1, y0 = 999, y1 = -1;
    for (let y = b[1]; y < b[3]; y++) for (let x = b[0]; x < b[2]; x++) { const i = (y * 390 + x) * 4; if (d[i] + d[i+1] + d[i+2] < 330) { x0 = Math.min(x0, x); x1 = Math.max(x1, x); y0 = Math.min(y0, y); y1 = Math.max(y1, y); } }
    return [x0, x1, x1 - x0 + 1, y0, y1];
  }, [s, j.b]);
  console.log(j.n, j.b.join(','), '-> x0,x1,w,y0,y1', r.join(','));
}
await browser.close();

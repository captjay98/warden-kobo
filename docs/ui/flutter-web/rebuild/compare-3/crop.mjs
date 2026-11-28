// Crop the dock button of 11 and 15, mock above app, 3x, to check the naira sign glyph.
import { chromium } from '/Users/captjay98/projects/warden-kobo/e2e/node_modules/@playwright/test/index.mjs';
import { readFileSync } from 'node:fs';
const OUT = new URL('.', import.meta.url).pathname;
const b = await chromium.launch();
const p = await b.newPage({ viewport: { width: 1170, height: 600 } });
await p.setContent('<body style="margin:0"><canvas id=c width=1170 height=600></canvas></body>');
const data = {};
for (const n of ['mock-11', 'app-11', 'mock-15', 'app-15']) data[n] = readFileSync(`${OUT}${n}.png`).toString('base64');
await p.evaluate(async (d) => {
  const x = document.getElementById('c').getContext('2d');
  x.imageSmoothingEnabled = false;
  let row = 0;
  for (const k of ['mock-11', 'app-11', 'mock-15', 'app-15']) {
    const img = await new Promise((r) => { const i = new Image(); i.onload = () => r(i); i.src = 'data:image/png;base64,' + d[k]; });
    x.drawImage(img, 0, 730, 390, 82, 0, row * 150, 1170, 246);
    row++;
  }
}, data);
await p.screenshot({ path: `${OUT}crop-btn.png` });
await b.close();

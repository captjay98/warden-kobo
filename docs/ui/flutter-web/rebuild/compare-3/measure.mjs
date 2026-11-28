// Measure row pitch on 18 and crop the 11/15 buttons. Reads mock-NN.png / app-NN.png next to this file.
import { chromium } from '/Users/captjay98/projects/warden-kobo/e2e/node_modules/@playwright/test/index.mjs';
import { readFileSync } from 'node:fs';
const OUT = new URL('.', import.meta.url).pathname;
const browser = await chromium.launch();
const page = await browser.newPage();
await page.setContent('<canvas id=c></canvas>');
const b64 = (n) => readFileSync(`${OUT}${n}.png`).toString('base64');
const res = await page.evaluate(async (imgs) => {
  const out = {};
  for (const [k, s] of Object.entries(imgs)) {
    const img = await new Promise((r) => { const i = new Image(); i.onload = () => r(i); i.src = 'data:image/png;base64,' + s; });
    const c = document.getElementById('c'); c.width = 390; c.height = 812;
    const g = c.getContext('2d'); g.drawImage(img, 0, 0);
    const d = g.getImageData(0, 0, 390, 812).data;
    // card fill is near #fcf9f3 (252,249,243) at x=200; list y runs where the pixel is within 3 of that
    const runs = []; let start = -1;
    for (let y = 80; y < 700; y++) {
      const i = (y * 390 + 24) * 4;
      const card = Math.abs(d[i] - 252) <= 3 && Math.abs(d[i + 1] - 249) <= 3 && Math.abs(d[i + 2] - 243) <= 4;
      if (card && start < 0) start = y;
      if (!card && start >= 0) { if (y - start > 20) runs.push([start, y - 1, y - start]); start = -1; }
    }
    out[k] = runs;
  }
  return out;
}, { 'mock-18': b64('mock-18'), 'app-18': b64('app-18') });
console.log(JSON.stringify(res));
await browser.close();

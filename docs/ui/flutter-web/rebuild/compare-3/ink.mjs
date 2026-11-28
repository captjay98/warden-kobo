// Ink of the primary button label (light pixels inside the brown button), mock vs app, to check label weight.
import { chromium } from '/Users/captjay98/projects/warden-kobo/e2e/node_modules/@playwright/test/index.mjs';
import { readFileSync } from 'node:fs';
const OUT = new URL('.', import.meta.url).pathname;
const b = await chromium.launch();
const p = await b.newPage();
await p.setContent('<canvas id=c></canvas>');
const names = ['01','02','03','04','05','06','07','08','09','10','11','12','17','18'];
const data = {};
for (const n of names) for (const k of ['mock', 'app']) data[`${k}-${n}`] = readFileSync(`${OUT}${k}-${n}.png`).toString('base64');
const res = await p.evaluate(async (d) => {
  const out = {};
  for (const [k, s] of Object.entries(d)) {
    const img = await new Promise((r) => { const i = new Image(); i.onload = () => r(i); i.src = 'data:image/png;base64,' + s; });
    const c = document.getElementById('c'); c.width = 390; c.height = 812;
    const g = c.getContext('2d'); g.drawImage(img, 0, 0);
    const px = g.getImageData(0, 0, 390, 812).data;
    // find brown button rows: pixel (30, y) close to rgb(141,51,20)
    let top = -1, bot = -1;
    for (let y = 640; y < 812; y++) {
      const i = (y * 390 + 40) * 4;
      const brown = Math.abs(px[i] - 141) < 12 && Math.abs(px[i + 1] - 51) < 12 && Math.abs(px[i + 2] - 20) < 12;
      if (brown && top < 0) top = y;
      if (brown) bot = y;
    }
    let ink = 0;
    for (let y = top; y <= bot; y++) for (let x = 60; x < 330; x++) { const i = (y * 390 + x) * 4; if (px[i] > 200 && px[i + 1] > 200) ink++; }
    out[k] = { top, bot, h: bot - top + 1, ink };
  }
  return out;
}, data);
console.log(JSON.stringify(res));
await b.close();

// Zoomed, stacked crops: node crop.mjs out.png scale  name x y w h  name x y w h ...
import { chromium } from '/Users/captjay98/projects/warden-kobo/e2e/node_modules/@playwright/test/index.mjs';
import { readFileSync, writeFileSync } from 'node:fs';
const OUT = new URL('.', import.meta.url).pathname;
const [, , out, scale, ...a] = process.argv;
const browser = await chromium.launch();
const page = await browser.newPage();
await page.setContent('<canvas id=c></canvas>');
const parts = [];
for (let i = 0; i < a.length; i += 5) parts.push({ n: a[i], r: a.slice(i + 1, i + 5).map(Number) });
const imgs = parts.map((p) => readFileSync(`${OUT}${p.n}.png`).toString('base64'));
const url = await page.evaluate(async ([imgs, parts, k]) => {
  const c = document.getElementById('c');
  const W = Math.max(...parts.map((p) => p.r[2])) * k;
  const H = parts.reduce((s, p) => s + p.r[3] * k + 4, 0);
  c.width = W; c.height = H;
  const g = c.getContext('2d');
  g.imageSmoothingEnabled = false;
  let y = 0;
  for (let i = 0; i < parts.length; i++) {
    const img = await new Promise((r) => { const m = new Image(); m.onload = () => r(m); m.src = 'data:image/png;base64,' + imgs[i]; });
    const [x, yy, w, h] = parts[i].r;
    g.drawImage(img, x, yy, w, h, 0, y, w * k, h * k);
    y += h * k + 4;
  }
  return c.toDataURL('image/png');
}, [imgs, parts, Number(scale)]);
writeFileSync(`${OUT}${out}`, Buffer.from(url.split(',')[1], 'base64'));
await browser.close();

// Pixel diff of base-light vs new-light for the listed screens: count of differing pixels and their bounding box.
import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';
import { readFileSync } from 'node:fs';
const D = '/Users/captjay98/projects/warden-kobo/docs/ui/flutter-web/rebuild/dark-build/';
const b = await chromium.launch(); const p = await b.newPage();
await p.setContent('<canvas id=c></canvas>');
for (const n of process.argv.slice(2)) {
  const a = readFileSync(`${D}base-light/app-${n}.png`).toString('base64');
  const c = readFileSync(`${D}new-light/app-${n}.png`).toString('base64');
  const r = await p.evaluate(async ([a, c]) => {
    const load = (s) => new Promise((r) => { const i = new Image(); i.onload = () => r(i); i.src = 'data:image/png;base64,' + s; });
    const px = async (s) => { const i = await load(s); const t = document.createElement('canvas'); t.width = i.width; t.height = i.height; const g = t.getContext('2d'); g.drawImage(i, 0, 0); return g.getImageData(0, 0, i.width, i.height); };
    const x = await px(a), y = await px(c); let n = 0, x0 = 1e9, y0 = 1e9, x1 = -1, y1 = -1, mx = 0;
    for (let i = 0; i < x.data.length; i += 4) { const d = Math.max(Math.abs(x.data[i] - y.data[i]), Math.abs(x.data[i + 1] - y.data[i + 1]), Math.abs(x.data[i + 2] - y.data[i + 2])); if (d) { n++; mx = Math.max(mx, d); const q = i / 4; const px_ = q % x.width, py = Math.floor(q / x.width); x0 = Math.min(x0, px_); x1 = Math.max(x1, px_); y0 = Math.min(y0, py); y1 = Math.max(y1, py); } }
    return { n, mx, box: [x0, y0, x1, y1] };
  }, [a, c]);
  console.log(n, JSON.stringify(r));
}
await b.close();

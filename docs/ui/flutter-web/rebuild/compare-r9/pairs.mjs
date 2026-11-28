// Montage + diff share. node pairs.mjs <scheme> [W]. Output pairs-<scheme>-<W>-<k>.png (5 screens per sheet, mock|app each at 0.6) and pairs-<scheme>.json
import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';
import { readFileSync, writeFileSync, existsSync } from 'node:fs';
const R = '/Users/captjay98/projects/warden-kobo/docs/ui/flutter-web/rebuild/';
const O = R + 'compare-r9/';
const scheme = process.argv[2] || 'light'; const W = process.argv[3] || '390';
const b = await chromium.launch(); const p = await b.newPage({ viewport: { width: 2200, height: 1000 } });
const b64 = (f) => readFileSync(f).toString('base64');
const res = {};
const nums = Array.from({ length: 20 }, (_, i) => String(i + 1).padStart(2, '0'));
const sheets = [nums.slice(0, 4), nums.slice(4, 8), nums.slice(8, 12), nums.slice(12, 16), nums.slice(16, 20)];
let k = 0;
for (const group of sheets) {
  k++;
  const cells = [];
  for (const n of group) {
    const app = `${O}app-${scheme}-${W}-${n}.png`;
    if (!existsSync(app)) { cells.push(''); continue; }
    const mock = scheme === 'light' ? `${R}compare-r7/mock-${n}.png` : `${O}dmock-${n}.png`;
    if (!existsSync(mock)) { cells.push(''); continue; }
    const crop = "left:0;top:0";
    cells.push(`<div style="display:flex;gap:4px;margin:0 6px"><div style="width:${390 * 0.62}px;height:${812 * 0.62}px;overflow:hidden;position:relative"><img src="data:image/png;base64,${b64(mock)}" style="position:absolute;${crop};transform-origin:0 0;transform:scale(.62);"></div><img src="data:image/png;base64,${b64(app)}" style="width:${390 * 0.62}px;height:${812 * 0.62}px"></div>`);
  }
  await p.setContent(`<body style="margin:0;background:#555;display:flex;padding:6px;color:#fff;font:12px sans-serif">${cells.map((c, i) => `<div>${group[i]}${c}</div>`).join('')}</body>`);
  await p.waitForTimeout(300);
  await p.screenshot({ path: `${O}pairs-${scheme}-${W}-${k}.png`, clip: { x: 0, y: 0, width: 2200, height: 530 } });
  // diff shares (dark compares the cropped mock)
  for (const n of group) {
    const app = `${O}app-${scheme}-${W}-${n}.png`; const mock = scheme === 'light' ? `${R}compare-r7/mock-${n}.png` : `${O}dmock-${n}.png`;
    if (!existsSync(app) || !existsSync(mock)) continue;
    res[n] = await p.evaluate(async ([a, m, dark]) => {
      const load = (s) => new Promise((r) => { const i = new Image(); i.onload = () => r(i); i.src = 'data:image/png;base64,' + s; });
      const [ia, im] = await Promise.all([load(a), load(m)]);
      const g = (img, ox, oy) => { const c = document.createElement('canvas'); c.width = 390; c.height = 812; const x = c.getContext('2d'); x.drawImage(img, ox, oy); return x.getImageData(0, 0, 390, 812).data; };
      const da = g(ia, 0, 0); const dm = dark ? g(im, 0, 0) : g(im, 0, 0);
      let n = 0; for (let i = 0; i < da.length; i += 4) if (Math.max(Math.abs(da[i] - dm[i]), Math.abs(da[i + 1] - dm[i + 1]), Math.abs(da[i + 2] - dm[i + 2])) > 24) n++;
      return Math.round(1000 * n / (390 * 812)) / 10;
    }, [b64(app), b64(mock), scheme === 'dark']);
  }
}
writeFileSync(`${O}pairs-${scheme}-${W}.json`, JSON.stringify(res));
console.log(scheme, W, JSON.stringify(res));
await b.close();

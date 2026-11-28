// Pair: the mock's dark phone (right half of dark-mocks/pair-sNN.png) | the app, dark, 390 wide. Output pairs/pair-NN.png.
import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';
import { readFileSync } from 'node:fs';
const R = '/Users/captjay98/projects/warden-kobo/docs/ui/flutter-web/rebuild/';
const b = await chromium.launch(); const p = await b.newPage({ viewport: { width: 880, height: 830 } });
const list = process.argv.length > 2 ? process.argv.slice(2).map(Number) : Array.from({ length: 20 }, (_, k) => k + 1);
for (const i of list) {
  const n = String(i).padStart(2, '0');
  const m = readFileSync(`${R}dark-mocks/pair-s${n}.png`).toString('base64');
  const a = readFileSync(`${R}dark-build/new-dark/app-${n}.png`).toString('base64');
  await p.setContent(`<body style="margin:0;background:#000;display:flex;gap:10px"><div style="width:470px;height:830px;overflow:hidden;position:relative"><img src="data:image/png;base64,${m}" style="position:absolute;left:-492px;top:-30px"></div><img src="data:image/png;base64,${a}" style="width:390px;height:812px"></body>`);
  await p.waitForTimeout(150);
  await p.screenshot({ path: `${R}dark-build/pairs/pair-${n}.png`, clip: { x: 0, y: 0, width: 870, height: 830 } });
}
await b.close();

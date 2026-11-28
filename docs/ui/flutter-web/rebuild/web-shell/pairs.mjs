// Mock frame (left) beside the build capture (right). Inputs: web-mocks/*.png and .tmp/ws/out/*.png. Never commit the pngs.
import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';
import { writeFileSync, mkdirSync } from 'node:fs';
const R = '/Users/captjay98/projects/warden-kobo/';
const M = R + 'docs/ui/flutter-web/rebuild/web-mocks/';
const O = R + '.tmp/ws/out/';
const P = R + '.tmp/ws/pairs/';
mkdirSync(P, { recursive: true });
const pairs = [
  ['today-1440-light', 'd-today-dock-1440-light', 'w1440-light-today'],
  ['today-1440-dark', 'd-today-dock-1440-dark', 'w1440-dark-today'],
  ['lettings-1440-light', 'n-dock-lettings-1440-light', 'w1440-light-detail'],
  ['lettings-1440-dark', 'n-dock-lettings-1440-dark', 'w1440-dark-detail'],
  ['today-1024-light', 'd-today-dock-1024-light', 'w1024-light-today'],
  ['today-768-light', 'd-today-dock-768-light', 'w768-light-today'],
];
const b = await chromium.launch();
const pg = await b.newPage({ viewport: { width: 2000, height: 1100 } });
for (const [n, m, a] of pairs) {
  writeFileSync(P + n + '.html', `<body style="margin:0;background:#888;display:flex;gap:8px;align-items:flex-start"><img src="file://${M}${m}.png" style="width:49.5%"><img src="file://${O}${a}.png" style="width:49.5%"></body>`);
  await pg.goto('file://' + P + n + '.html');
  await pg.waitForTimeout(300);
  await pg.screenshot({ path: P + 'pair-' + n + '.png', fullPage: true });
  console.log(n);
}
await b.close();

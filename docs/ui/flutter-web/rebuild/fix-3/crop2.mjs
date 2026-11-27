import { chromium } from '/Users/captjay98/projects/warden-kobo/e2e/node_modules/@playwright/test/index.mjs';
import { readFileSync } from 'node:fs';
const [,, a, b, out, y, h] = process.argv;
const br = await chromium.launch(); const p = await br.newPage({viewport:{width:1170,height:+h*2*3+20}});
const u = f => 'data:image/png;base64,' + readFileSync(f).toString('base64');
const box = s => `<div style="width:1170px;height:${h*3}px;overflow:hidden;position:relative;margin-bottom:4px"><img src="${u(s)}" style="position:absolute;left:0;top:-${y*3}px;width:1170px;image-rendering:pixelated"></div>`;
await p.setContent(`<body style="margin:0;background:#888">${box(a)}${box(b)}`); await p.waitForTimeout(300); await p.screenshot({path:out}); await br.close();

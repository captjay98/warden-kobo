import { chromium } from '/Users/captjay98/projects/warden-kobo/e2e/node_modules/@playwright/test/index.mjs';
import { readFileSync } from 'node:fs';
const b = await chromium.launch(); const p = await b.newPage({ viewport: { width: 1000, height: 400 } });
const m = readFileSync('mock-01.png').toString('base64'), a = readFileSync('app-01.png').toString('base64');
await p.setContent(`<body style="margin:0;background:#888"><div style="width:360px;height:60px;overflow:hidden;position:relative;margin:4px"><img src="data:image/png;base64,${m}" style="position:absolute;left:-20px;top:-690px;width:1170px;image-rendering:pixelated;transform-origin:0 0"></div><div style="width:360px;height:60px;overflow:hidden;position:relative;margin:4px"><img src="data:image/png;base64,${a}" style="position:absolute;left:-20px;top:-690px;width:1170px;image-rendering:pixelated"></div></body>`);
await p.waitForTimeout(500); await p.screenshot({ path: 'crop-btn.png', clip:{x:0,y:0,width:380,height:140} }); await b.close();

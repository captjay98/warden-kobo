import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';
import { readFileSync } from 'node:fs';
const [out, ...files] = process.argv.slice(2);
const b = await chromium.launch(); const p = await b.newPage({ viewport: { width: 1480, height: 960 } });
const cells = files.map((f) => `<div style="width:730px"><div style="color:#fff;font:11px sans-serif">${f}</div><img style="width:730px" src="data:image/png;base64,${readFileSync(f).toString('base64')}"></div>`);
await p.setContent(`<body style="margin:0;background:#444;display:flex;flex-wrap:wrap;gap:6px;width:1480px">${cells.join('')}</body>`);
await p.waitForTimeout(300); await p.screenshot({ path: out, fullPage: true }); await b.close();

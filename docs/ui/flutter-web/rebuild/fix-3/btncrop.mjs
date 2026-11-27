import { chromium } from '/Users/captjay98/projects/warden-kobo/e2e/node_modules/@playwright/test/index.mjs';
import { readFileSync, writeFileSync } from 'node:fs';
const [,, a, b, out] = process.argv;
const br = await chromium.launch(); const p = await br.newPage({viewport:{width:1200,height:300}});
const u = f => 'data:image/png;base64,' + readFileSync(f).toString('base64');
await p.setContent(`<body style="margin:0;background:#888"><div style="width:1170px;height:120px;overflow:hidden;position:relative"><img src="${u(a)}" style="position:absolute;left:-60px;top:-${process.argv[5]||680}px;width:1170px;image-rendering:pixelated;transform-origin:0 0"></div><div style="width:1170px;height:120px;overflow:hidden;position:relative;margin-top:4px"><img src="${u(b)}" style="position:absolute;left:-60px;top:-${process.argv[5]||680}px;width:1170px;image-rendering:pixelated"></div>`);
await p.waitForTimeout(300); await p.screenshot({path:out}); await br.close();

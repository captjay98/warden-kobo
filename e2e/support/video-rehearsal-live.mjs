// Live landing pages only (no access code): load, screenshot, and confirm the honest-demo text and the judge sign-in link.
import { createRequire } from 'node:module';
const require = createRequire(import.meta.url);
const { chromium } = require('@playwright/test');
const OUT = new URL('../../docs/evidence/video-rehearsal/', import.meta.url).pathname;
const b = await chromium.launch();
for (const [id, url] of [['live-waybill-safe', 'https://dxbgjfmwujnbl.cloudfront.net'], ['live-input-run', 'https://d3862plf5z5uoi.cloudfront.net']]) {
    const p = await (await b.newContext({ viewport: { width: 1440, height: 900 } })).newPage();
    const bad = [];
    p.on('request', (r) => { const h = new URL(r.url()).host; if (!url.includes(h)) bad.push(h); });
    const res = await p.goto(url, { waitUntil: 'networkidle', timeout: 60000 });
    await p.screenshot({ path: `${OUT}${id}-landing.png` });
    const about = await p.goto(`${url}/about`, { waitUntil: 'networkidle', timeout: 60000 });
    await p.screenshot({ path: `${OUT}${id}-about.png` });
    const login = await p.goto(`${url}/judge/login`, { timeout: 60000 });
    console.log(id, 'landing', res.status(), p.url(), 'about', about.status(), 'judge/login', login.status(), 'other hosts:', [...new Set(bad)].join(',') || 'none');
}
await b.close();

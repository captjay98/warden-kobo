import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';
const b = await chromium.launch(); const p = await b.newPage({ viewport: { width: 1000, height: 1000 }, reducedMotion: 'reduce' });
await p.goto('file:///Users/captjay98/projects/warden-kobo/docs/ui/mocks/mai-gida-dark.html'); await p.evaluate(() => document.fonts.ready); await p.waitForTimeout(800);
for (let i = 1; i <= 20; i++) { const n = String(i).padStart(2, '0');
  const loc = p.locator(`[data-shot="s${n}"] .side[data-theme=dark] .phone`).first();
  try { await loc.evaluate((e) => { e.style.boxShadow = 'none'; e.style.borderRadius = '0'; e.style.border = '0'; }); const bb = await loc.boundingBox(); await loc.screenshot({ path: `dmock-${n}.png` }); console.log(n, Math.round(bb.width), Math.round(bb.height)); } catch (e) { console.log('FAIL', n, String(e).slice(0, 100)); } }
await b.close();

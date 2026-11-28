// Computed style and width of the mock's rule-strip detail on s12.
import { chromium } from '/Users/captjay98/projects/warden-kobo/e2e/node_modules/@playwright/test/index.mjs';
import { readFileSync } from 'node:fs';
const ORIGIN = 'http://127.0.0.1:8210';
const html = readFileSync('/Users/captjay98/projects/warden-kobo/docs/ui/mocks/mai-gida.html', 'utf8');
const browser = await chromium.launch();
const page = await (await browser.newContext({ viewport: { width: 700, height: 900 } })).newPage();
await page.route('**/mock-j.html', (r) => r.fulfill({ contentType: 'text/html', body: html }));
await page.goto(`${ORIGIN}/mock-j.html`, { waitUntil: 'load' });
await page.evaluate(() => document.fonts.ready);
const r = await page.evaluate(() => {
  const spans = [...document.querySelectorAll('.rule-strip span:not(.rule-dot)')].filter((s) => s.textContent.startsWith('Tenant gets 48h'));
  return spans.map((s) => {
    const cs = getComputedStyle(s);
    const b = s.getBoundingClientRect();
    return { fs: cs.fontSize, fw: cs.fontWeight, ff: cs.fontFamily, ls: cs.letterSpacing, w: b.width, h: b.height, lh: getComputedStyle(s.parentElement).lineHeight, pfs: getComputedStyle(s.parentElement).fontSize };
  });
});
console.log(JSON.stringify(r));
await browser.close();

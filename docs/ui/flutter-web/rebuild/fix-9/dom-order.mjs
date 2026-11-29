import { open, signIn, go } from './lib.mjs';
const { browser, page } = await open();
await signIn(page);
await go(page, '#/today', 3500);
const rows = await page.evaluate(() => [...document.querySelectorAll('flt-semantics[tabindex], flt-semantics[role=button], input')].slice(0, 40).map((e, i) => {
  const r = e.getBoundingClientRect();
  return `${i} ${e.tagName.toLowerCase()} tab=${e.getAttribute('tabindex')} @${Math.round(r.x)},${Math.round(r.y)} ${(e.getAttribute('aria-label') || e.innerText || '').replace(/\s+/g, ' ').slice(0, 40)}`;
}));
console.log(rows.join('\n'));
await browser.close();

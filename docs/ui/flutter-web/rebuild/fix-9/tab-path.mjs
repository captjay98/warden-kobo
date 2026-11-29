// N6: press Tab in a real browser and log the label of every stop, for Today, My lettings and Explore.
import { open, signIn, go, OUT } from './lib.mjs';
const { browser, page } = await open({ scheme: process.env.SCHEME || 'light' });
await signIn(page);
const label = () => page.evaluate(() => {
  const a = document.activeElement; if (!a) return 'none';
  const r = a.getBoundingClientRect();
  const t = (a.getAttribute('aria-label') || a.value || '').replace(/\s+/g, ' ').slice(0, 50) || ('~' + (a.innerText || '').replace(/\s+/g, ' ').slice(0, 40));
  return `${a.tagName.toLowerCase()}${a.getAttribute('role') ? '[' + a.getAttribute('role') + ']' : ''} @${Math.round(r.x)},${Math.round(r.y)} ${Math.round(r.width)}x${Math.round(r.height)} "${t}"`;
});
for (const [name, hash] of [['today', '#/today'], ['lettings', '#/lettings'], ['explore', '#/explore']]) {
  // A fresh load of the page (the session is kept), so no field from sign-in is left behind, then Tab from the top.
  await page.goto('http://127.0.0.1:8210/app/' + hash);
  await page.waitForSelector('flt-glass-pane', { state: 'attached' });
  await page.waitForTimeout(6000);
  await page.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click());
  await page.waitForTimeout(1500);
  const stops = [];
  for (let i = 0; i < 24; i++) {
    await page.keyboard.press('Tab'); await page.waitForTimeout(150);
    stops.push(await label());
    if (i === 6) await page.screenshot({ path: OUT + `tab-${name}-${process.env.SCHEME || 'light'}.png` });
  }
  console.log(`--- ${name}`); stops.forEach((s, i) => console.log(String(i + 1).padStart(2), s));
  const dup = stops.filter((s, i) => i > 0 && s === stops[i - 1]);
  console.log(name, 'consecutive duplicate stops:', dup.length);
}
await browser.close();

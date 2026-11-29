// Fix 9 pairs: the live :8210 build at 1440 beside the web mock frame, one image per pair.
import { open, signIn, go, OUT } from './lib.mjs';
import fs from 'node:fs';
const MOCKS = '/Users/captjay98/projects/warden-kobo/docs/ui/flutter-web/rebuild/web-mocks/';
const pairs = [
  ['today', 'light', '#/today', 'd-today-dock-1440-light.png'],
  ['lettings-pane', 'light', '#/lettings/MG-KD-7A7B95', 'w01-lettings-1440.png'],
  ['explore', 'light', '#/explore', 'w08-explore-1440.png'],
  ['flat', 'light', null, 'w09-flat-detail-1440.png'],
  ['settings', 'light', '#/settings', 'w20-settings-1440.png'],
  ['inbox', 'dark', '#/inbox', 'w19-inbox-1440.png'],
];
for (const scheme of ['light', 'dark']) {
  const mine = pairs.filter((p) => p[1] === scheme);
  const { browser, page } = await open({ scheme });
  await signIn(page);
  for (const [name, , hash, mock] of mine) {
    if (hash) await go(page, hash, 6000);
    else {
      await go(page, '#/explore', 6000);
      await page.mouse.click(520, 330); // first flat card
      await page.waitForTimeout(5000);
    }
    const app = OUT + `p-${name}-${scheme}.png`;
    await page.screenshot({ path: app });
    console.log(name, scheme, await page.evaluate(() => location.hash));
    // Side by side: the mock left, the app right.
    const html = `<body style="margin:0;display:flex;gap:8px;background:#888"><img src="file://${MOCKS + mock}" style="width:1440px"><img src="file://${app}" style="width:1440px"></body>`;
    fs.writeFileSync(OUT + 'pair.html', html);
    const p2 = await browser.newPage({ viewport: { width: 2888, height: 960 } });
    await p2.goto('file://' + OUT + 'pair.html'); await p2.waitForTimeout(500);
    await p2.screenshot({ path: OUT + `pair-${name}-${scheme}.png` });
    await p2.close();
  }
  await browser.close();
}

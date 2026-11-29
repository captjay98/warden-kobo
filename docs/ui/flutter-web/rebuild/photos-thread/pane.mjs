// Desktop: the real disputed letting's pane with the thread (thread GET answered from the fixture).
process.env.F9_LIVE = '1';
import fs from 'node:fs';
import { open, signIn, go } from '../fix-9/lib.mjs';
const OUT = '/Users/captjay98/projects/warden-kobo/docs/ui/flutter-web/rebuild/photos-thread/';
const THREAD = { ok: true, data: { messages: [ { id: 1, author_name: 'Tenant Amina', author_role: 'tenant', mine: true, body: 'The keys do not open the gate.', at: '2026-11-29T10:02:11+01:00', attachments: [{ id: 3, kind: 'photo', name: 'gate.jpg', size_bytes: 183422, url: 'http://127.0.0.1:8210/__testphoto/0.jpg' }] }, { id: 3, author_name: 'MaiGida Dispute Resolver', author_role: 'resolver', mine: false, body: 'Please send a photo of the lock and the new key.', at: '2026-11-29T10:31:00+01:00', attachments: [] } ], page: { page: 1, per_page: 100, has_more: false, total: 2 } }, meta: { notice: 'Never share a release or reject code in this thread. MaiGida will never ask for one.' } };
for (const scheme of ['light', 'dark']) {
  const { browser, ctx, page } = await open({ width: 1440, height: 900, scheme });
  await ctx.route(/\/api\/v1\/lettings\/[^/]+\/dispute\/messages/, (r) => r.request().method() === 'GET' ? r.fulfill({ json: THREAD }) : r.continue());
  await ctx.route('http://127.0.0.1:8210/__testphoto/*', (r) => r.fulfill({ status: 200, contentType: 'image/jpeg', body: fs.readFileSync('/Users/captjay98/projects/warden-kobo/.tmp/ptphotos/test-1.jpg') }));
  await signIn(page, '08030000001');
  await go(page, '#/lettings', 3500);
  await page.mouse.click(357, 243); await page.waitForTimeout(2500);
  await page.mouse.click(200, 375); await page.waitForTimeout(4000);
  await page.screenshot({ path: OUT + `pane-thread-1440-${scheme}.png` });
  await browser.close();
}
console.log('ok');

// Captures for photos-thread-release-flutter.md. F9_LIVE=1: :8210 serves public/app itself.
// No upload: listing JSON is rewritten in the browser to carry photo urls that are fulfilled from local
// test JPEGs, and the thread endpoint is answered from a fixture. Nothing is sent to the server.
process.env.F9_LIVE = '1';
import fs from 'node:fs';
import { open, signIn, go } from '../fix-9/lib.mjs';

const ROOT = '/Users/captjay98/projects/warden-kobo';
const OUT = ROOT + '/docs/ui/flutter-web/rebuild/photos-thread/';
fs.mkdirSync(OUT, { recursive: true });
const P = [ROOT + '/.tmp/ptphotos/test-1.jpg', ROOT + '/.tmp/ptphotos/test-2.jpg'];
const photo = (i) => ({ id: 900 + i, url: `http://127.0.0.1:8210/__testphoto/${i}.jpg`, w: 1600, h: 1200 });
const THREAD = {
  ok: true,
  data: {
    messages: [
      { id: 1, author_name: 'Tenant Amina', author_role: 'tenant', mine: true, body: 'The keys do not open the gate. <b>not bold</b>', at: '2026-11-29T10:02:11+01:00',
        attachments: [{ id: 3, kind: 'photo', name: 'gate.jpg', size_bytes: 183422, url: 'http://127.0.0.1:8210/__testphoto/0.jpg' }] },
      { id: 2, author_name: 'Landlord Musa', author_role: 'landlord', mine: false, body: 'The caretaker changed the padlock on Friday.', at: '2026-11-29T10:20:00+01:00', attachments: [] },
      { id: 3, author_name: 'MaiGida Dispute Resolver', author_role: 'resolver', mine: false, body: 'Please send a photo of the lock and the new key.', at: '2026-11-29T10:31:00+01:00', attachments: [] },
    ],
    page: { page: 1, per_page: 100, has_more: false, total: 3 },
  },
  meta: { workspace: 'sandbox', notice: 'Never share a release or reject code in this thread. MaiGida will never ask for one.' },
};

function withPhotos(body) {
  const add = (l, i) => { if (l && typeof l === 'object' && 'title' in l && i < 3) { l.photos = [photo(0), photo(1)]; l.photo_count = 2; } };
  const d = body?.data;
  if (Array.isArray(d?.listings)) d.listings.forEach(add);
  else if (d && 'title' in d) add(d, 0);
  return body;
}
function disputed(body) {
  const walk = (o) => { if (o && typeof o === 'object') for (const k of Object.keys(o)) { if (k === 'deal_state') o[k] = 'disputed_pending_resolution'; else walk(o[k]); } };
  walk(body?.data);
  return body;
}

async function wire(ctx, { thread = false } = {}) {
  await ctx.route('http://127.0.0.1:8210/__testphoto/*', (r) => {
    const i = Number(r.request().url().match(/(\d)\.jpg/)[1]);
    r.fulfill({ status: 200, contentType: 'image/jpeg', body: fs.readFileSync(P[i % 2]) });
  });
  await ctx.route(/\/api\/v1\/listings(\/\d+)?(\?.*)?$/, async (r) => {
    if (r.request().method() !== 'GET') return r.continue();
    const res = await r.fetch();
    r.fulfill({ response: res, json: withPhotos(await res.json()) });
  });
  await ctx.route(/\/api\/v1\/lettings\/[^/]+\/dispute\/messages/, (r) =>
    r.request().method() === 'GET' ? r.fulfill({ json: THREAD }) : r.continue());
  if (thread) await ctx.route(/\/api\/v1\/lettings\/[^/?]+$/, async (r) => {
    const res = await r.fetch();
    r.fulfill({ response: res, json: disputed(await res.json()) });
  });
}

const looked = [];
async function shot(page, name) { await page.screenshot({ path: OUT + name }); looked.push(name); }

for (const scheme of ['light', 'dark']) {
  // Phone 390
  {
    const { browser, ctx, page } = await open({ width: 390, height: 844, scheme, phone: true });
    await wire(ctx);
    await signIn(page, '08030000002');
    await go(page, '#/explore', 3500); await shot(page, `explore-390-${scheme}.png`);
    const firstId = await page.evaluate(async () => {
      const r = await fetch('/api/v1/listings'); const j = await r.json(); return j.data.listings[0].id;
    });
    await go(page, `#/explore/${firstId}`, 3500); await shot(page, `flat-detail-390-${scheme}.png`);
    await go(page, '#/explore/post', 3000);
    const chooser = page.waitForEvent('filechooser', { timeout: 6000 }).catch(() => null);
    await page.getByText('Add photos').first().click().catch(() => {});
    const fc = await chooser;
    if (fc) { await fc.setFiles(P); await page.waitForTimeout(1500); }
    await shot(page, `post-flat-photos-390-${scheme}.png`);
    await go(page, '#/lettings/DEMO/dispute/messages', 3500); await shot(page, `thread-390-${scheme}.png`);
    await browser.close();
  }
  // Desktop 1440
  {
    const { browser, ctx, page } = await open({ width: 1440, height: 900, scheme });
    await wire(ctx, { thread: true });
    await signIn(page, '08030000001');
    await go(page, '#/explore', 3500); await shot(page, `explore-1440-${scheme}.png`);
    await go(page, '#/lettings', 3500);
    const ref = await page.evaluate(async () => {
      const t = localStorage.getItem('flutter.maigida.token') || '';
      return location.hash;
    });
    await shot(page, `lettings-thread-1440-${scheme}.png`);
    await go(page, '#/check', 3000); await shot(page, `check-quote-1440-${scheme}.png`);
    await browser.close();
  }
}
fs.writeFileSync(OUT + 'looked.txt', looked.join('\n') + '\n');
console.log('done', looked.length);

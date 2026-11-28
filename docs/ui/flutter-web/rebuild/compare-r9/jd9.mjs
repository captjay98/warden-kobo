import { sess, go, shot, browser } from './ui9.mjs';
const REF = process.argv[2];
const tp = await sess('08030000001'); await go(tp, `#/lettings/${REF}/receipt`, 7000); await shot(tp, 'jd9-receipt-fresh');
const dl = tp.waitForEvent('download', { timeout: 15000 }).catch(() => null);
await tp.getByText(/Download stamped PDF receipt/).first().click({ timeout: 8000 }).catch((e) => console.log('no dl button', String(e).slice(0, 80)));
const d = await dl; if (d) { await d.saveAs('/Users/captjay98/projects/warden-kobo/.tmp/receipt.pdf'); console.log('download', d.suggestedFilename()); } else console.log('no download event');
await browser.close();

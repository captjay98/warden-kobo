import { sess, go, shot, browser } from './ui9.mjs';
import { existsSync, readFileSync, unlinkSync, writeFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
const REF = process.argv[2]; const AGENT = process.env.AGENT || '08030000002';
const CF = '/Users/captjay98/projects/warden-kobo/.tmp/code.txt'; if (existsSync(CF)) unlinkSync(CF);
const state = () => execFileSync('php', ['artisan', 'tinker', '--execute', `echo DB::table("escrow_deals")->where("id", DB::table("lettings")->where("ref","${REF}")->value("deal_id"))->value("state");`], { cwd: '/Users/captjay98/projects/warden-kobo/mai-gida' }).toString().trim().split('\n').pop();
const tp = await sess('08030000001'); await go(tp, `#/lettings/${REF}/codes`, 6000);
await tp.screenshot({ path: 'j-codes-crop.png', clip: { x: 1000, y: 700, width: 440, height: 200 } }); console.log('crop saved');
for (let i = 0; i < 150 && !existsSync(CF); i++) await tp.waitForTimeout(2000);
const code = readFileSync(CF, 'utf8').trim(); console.log('code len', code.length);
const ap = await sess(AGENT); await go(ap, `#/lettings/${REF}/keypad`, 5000);
await ap.getByText('Release code').first().click(); await ap.waitForTimeout(600);
for (const d of code) { await ap.getByText(d, { exact: true }).last().click({ timeout: 6000 }); await ap.waitForTimeout(400); }
await shot(ap, 'jd8-keyed');
await ap.mouse.click(1423, 767).catch(() => {}); // fallthrough; the Release button is the submit
await ap.waitForTimeout(4000); await shot(ap, 'jd8-result'); console.log('deal', state());
await go(tp, `#/lettings/${REF}/receipt`, 6000); await shot(tp, 'jd9-receipt');
const dl = tp.waitForEvent('download', { timeout: 15000 }).catch(() => null);
await tp.getByText(/Download stamped PDF receipt/).first().click({ timeout: 8000 }).catch((e) => console.log('no dl button', String(e).slice(0, 80)));
const d = await dl; if (d) { await d.saveAs('/Users/captjay98/projects/warden-kobo/.tmp/receipt.pdf'); console.log('download', d.suggestedFilename()); } else console.log('no download event');
await browser.close();

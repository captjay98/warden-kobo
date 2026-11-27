import { chromium } from '/Users/captjay98/projects/warden-kobo/e2e/node_modules/@playwright/test/index.mjs';
import { readFileSync } from 'node:fs';
const D = new URL('.', import.meta.url).pathname, B = D.replace('fix-3/', 'compare-2/');
const b = await chromium.launch(); const p = await b.newPage(); await p.setContent('<canvas id=c></canvas>');
const names = ['01','02','05','11','15','18'];
const data = {};
for (const n of names) { data['mock-'+n] = readFileSync(`${D}mock-${n}.png`).toString('base64'); data['before-'+n] = readFileSync(`${B}app-${n}.png`).toString('base64'); data['after-'+n] = readFileSync(`${D}app-${n}.png`).toString('base64'); }
const res = await p.evaluate(async (d) => { const out = {};
 for (const [k, s] of Object.entries(d)) {
  const img = await new Promise((r) => { const i = new Image(); i.onload = () => r(i); i.src = 'data:image/png;base64,' + s; });
  const c = document.getElementById('c'); c.width = 390; c.height = 812; const g = c.getContext('2d'); g.drawImage(img, 0, 0);
  const px = g.getImageData(0, 0, 390, 812).data; let top=-1,bot=-1;
  for (let y = 640; y < 812; y++) { const i=(y*390+40)*4; const br = Math.abs(px[i]-141)<12&&Math.abs(px[i+1]-51)<12&&Math.abs(px[i+2]-20)<12; if (br&&top<0) top=y; if (br) bot=y; }
  let ink=0; for (let y=top;y<=bot;y++) for (let x=60;x<330;x++){const i=(y*390+x)*4; if(px[i]>200&&px[i+1]>200) ink++;}
  out[k]=ink; } return out; }, data);
for (const n of names) console.log(n, 'mock', res['mock-'+n], 'before', res['before-'+n], 'after', res['after-'+n], 'after/mock', (res['after-'+n]/res['mock-'+n]).toFixed(2));
await b.close();

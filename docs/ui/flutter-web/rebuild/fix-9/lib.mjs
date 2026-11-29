// Shared helpers for the fix-9 browser scripts. Serves the build under test from disk at /app/ (route
// interception) so the :8210 server and public/app are never touched.
import { chromium } from '/Users/captjay98/projects/tatsuniya/node_modules/@playwright/test/index.mjs';
import fs from 'node:fs';
import path from 'node:path';

export const ROOT = '/Users/captjay98/projects/warden-kobo';
export const BUILD = process.env.F9_BUILD || ROOT + '/.tmp/f9/web';
export const OUT = ROOT + '/.tmp/f9/out/';
fs.mkdirSync(OUT, { recursive: true });
const MIME = { '.html': 'text/html', '.js': 'text/javascript', '.mjs': 'text/javascript', '.json': 'application/json', '.wasm': 'application/wasm', '.png': 'image/png', '.otf': 'font/otf', '.ttf': 'font/ttf', '.woff2': 'font/woff2', '.svg': 'image/svg+xml', '.css': 'text/css' };

export async function open({ width = 1440, height = 900, scheme = 'light', phone = false } = {}) {
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width, height }, reducedMotion: 'reduce', colorScheme: scheme, ...(phone ? { isMobile: true, hasTouch: true, deviceScaleFactor: 1 } : {}) });
  // F9_LIVE=1: no interception, the :8210 server serves public/app itself.
  if (!process.env.F9_LIVE) await ctx.route('http://127.0.0.1:8210/app/**', async (route) => {
    const u = new URL(route.request().url());
    let rel = decodeURIComponent(u.pathname.replace(/^\/app\//, '')) || 'index.html';
    let f = path.join(BUILD, rel);
    if (!fs.existsSync(f) || fs.statSync(f).isDirectory()) f = path.join(BUILD, 'index.html');
    await route.fulfill({ status: 200, body: fs.readFileSync(f), contentType: MIME[path.extname(f)] || 'application/octet-stream' });
  });
  const page = await ctx.newPage();
  return { browser, ctx, page };
}

export const act = (page) => page.evaluate(() => { const a = document.activeElement; return a ? `${a.tagName}|${a.getAttribute('role') || ''}|${(a.getAttribute('aria-label') || a.value || '').slice(0, 40)}` : 'none'; });

export async function signIn(page, phone = '08030000003', pw = 'maigida-local-1') {
  await page.goto('http://127.0.0.1:8210/app/');
  await page.waitForSelector('flt-glass-pane', { state: 'attached' });
  await page.waitForTimeout(2500);
  await page.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click());
  await page.waitForTimeout(800);
  await page.evaluate(() => { location.hash = '#/auth/sign-in'; });
  await page.waitForTimeout(2500);
  const f = async (i, t) => { const e = page.locator('input:visible').nth(i); await e.click(); await page.waitForTimeout(300); await page.keyboard.type(t, { delay: 30 }); };
  await f(0, phone); await f(1, pw);
  await page.keyboard.press('Enter'); await page.waitForTimeout(500);
  if (await page.getByText('Sign in to MaiGida').count()) await page.getByText('Sign in to MaiGida').first().click();
  await page.waitForTimeout(4500);
}
export const go = async (page, h, w = 2500) => { await page.evaluate((x) => { location.hash = x; }, h); await page.waitForTimeout(w); };

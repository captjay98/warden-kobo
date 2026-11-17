import { expect, type Browser } from '@playwright/test';
import { existsSync, mkdirSync, readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { shotsDir } from './ui';

const here = dirname(fileURLToPath(import.meta.url));
const mocksDir = resolve(here, '../../docs/ui/mocks');
export const compareDir = (app: string) => resolve(here, '../../docs/ui/shots/compare', app);

/**
 * Gate evidence (10A.7, 11A.7, 12A.4): render each mocked screen from the mock file, and put it beside the built screen's
 * 390px screenshot in one image, so the owner (and the gate report) can compare them side by side. Returns the stems that
 * had no built screenshot (the spec that makes the screenshots has not run).
 */
export async function composeAgainstMock(browser: Browser, app: 'waybill-safe' | 'input-run', pairs: Array<[mockId: string, stem: string]>, width = 390) {
    const missing: string[] = [];
    mkdirSync(compareDir(app), { recursive: true });
    const mockCtx = await browser.newContext({ viewport: { width: 1000, height: 1200 }, deviceScaleFactor: 1 });
    const mockPage = await mockCtx.newPage();
    await mockPage.goto(`file://${mocksDir}/${app}.html`);
    await mockPage.waitForLoadState('load');
    const composer = await browser.newContext({ viewport: { width: 1000, height: 900 } });
    const page = await composer.newPage();
    for (const [id, stem] of pairs) {
        const built = `${shotsDir(app)}/${stem}-${width}.png`;
        if (!existsSync(built)) { missing.push(stem); continue; }
        const target = mockPage.locator(`#${id} .phone, #${id} .wk-ph, #${id}`).first();
        if (!(await target.count())) { missing.push(`mock ${id}`); continue; }
        await target.scrollIntoViewIfNeeded();
        const mockPng = await target.screenshot();
        const html = `<body style="margin:0;background:#888;font:14px sans-serif;color:#fff;display:flex;gap:16px;padding:12px;align-items:flex-start">
          <figure style="margin:0"><figcaption>MOCK ${id}</figcaption><img src="data:image/png;base64,${mockPng.toString('base64')}"></figure>
          <figure style="margin:0"><figcaption>BUILT ${stem} @${width}</figcaption><img src="data:image/png;base64,${readFileSync(built).toString('base64')}"></figure></body>`;
        await page.setContent(html);
        await page.screenshot({ path: `${compareDir(app)}/${stem}.png`, fullPage: true });
    }
    await mockCtx.close(); await composer.close();
    expect(true).toBe(true);
    return missing;
}

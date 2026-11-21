import { expect, test, type Page } from '@playwright/test';
import { mkdirSync, appendFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { checkScreen, shotsDir, type Finding } from '../support/ui';
import { base, judgeSession, startOver, watchHosts, assertOnlyOwnHosts } from './support';

// H4.2 on the LIVE apps. WK_LIVE_URL, WK_LIVE_CODE and WK_LIVE_APP (waybill-safe | input-run) come from the environment only.
const app = process.env.WK_LIVE_APP ?? 'waybill-safe';
const dark = process.env.WK_LIVE_DARK === '1';
const log = resolve(process.cwd(), '../docs/notes/walkthrough-log/heist-ui-live.log');
const out = (s: string) => { mkdirSync(resolve(log, '..'), { recursive: true }); appendFileSync(log, `${app}${dark ? ' dark' : ''} ${s}\n`); };
const sizes: [number, number][] = [[1440, 900], [1024, 768], [390, 844], [360, 800]];

async function extra(page: Page, screen: string, w: number): Promise<Finding[]> {
    const r = await page.evaluate(() => {
        const small: string[] = [];
        document.querySelectorAll<HTMLElement>('body *').forEach((e) => {
            if (!([...e.childNodes].some((n) => n.nodeType === 3 && (n.textContent ?? '').trim()))) return;
            const r = e.getBoundingClientRect(); const s = getComputedStyle(e);
            if (r.width === 0 || s.display === 'none' || s.visibility === 'hidden') return;
            if (parseFloat(s.fontSize) < 12) small.push(`${e.tagName.toLowerCase()}.${String(e.className).slice(0, 30)} ${s.fontSize} "${(e.textContent ?? '').trim().slice(0, 20)}"`);
        });
        const literal: string[] = [];
        const colourProps = ['color', 'background-color', 'border-color', 'background', 'border', 'fill', 'stroke', 'box-shadow', 'outline'];
        const lit = /#[0-9a-fA-F]{3,8}\b|\brgba?\(|\bhsla?\(/;
        document.querySelectorAll<HTMLElement>('[style]').forEach((e) => { if (lit.test(e.getAttribute('style') ?? '')) literal.push(`inline style on ${e.tagName.toLowerCase()}: ${(e.getAttribute('style') ?? '').slice(0, 60)}`); });
        for (const sh of [...document.styleSheets]) {
            let rules: CSSRuleList; try { rules = sh.cssRules; } catch { continue; }
            const walk = (list: CSSRuleList) => { for (const ru of [...list]) {
                if (ru instanceof CSSStyleRule) {
                    if (/^(:root|html)(\[[^\]]*\])?$/.test(ru.selectorText.trim()) || ru.selectorText.includes(':root')) continue;
                    for (const p of colourProps) { const v = ru.style.getPropertyValue(p); if (v && !v.includes('var(') && lit.test(v)) literal.push(`${ru.selectorText.slice(0, 50)} { ${p}: ${v.slice(0, 40)} }`); }
                } else if ('cssRules' in ru) walk((ru as CSSGroupingRule).cssRules);
            } };
            walk(rules);
        }
        return { small, literal: [...new Set(literal)] };
    });
    const f: Finding[] = [];
    for (const s of r.small) f.push({ screen, width: w, kind: 'font<12px', detail: s });
    for (const s of r.literal) f.push({ screen, width: w, kind: 'literal-colour', detail: s });
    return f;
}

test.use({ colorScheme: dark ? 'dark' : 'light' });
test(`${app}${dark ? ' dark' : ''}: heist UI gates`, async ({ page }) => {
    const hosts = new Set<string>(); watchHosts(page, hosts);
    const findings: Finding[] = [];
    mkdirSync(shotsDir(app), { recursive: true });
    const widths = dark ? sizes.filter(([w]) => w === 390 || w === 360 || w === 1440) : sizes;
    const run = async (screen: string, label: string) => { for (const [w, h] of widths) { findings.push(...await checkScreen(page, app, `qa-${screen}${dark ? '-dark' : ''}`, w, h)); findings.push(...await extra(page, screen, w)); out(`${label} ${w} done`); } };

    if (!dark) {
        await page.goto('/'); await run('landing', 'landing');
        await page.goto('/sign-in'); await run('signin', 'sign-in');
    } else {
        await page.goto('/'); await run('landing', 'landing');
        await page.goto('/sign-in'); await run('signin', 'sign-in');
    }
    await judgeSession(page);
    expect(await startOver(page), 'the judge console opens').toBe(200);
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/console'); await page.waitForLoadState('networkidle');
    await run('console', 'console');
    await page.getByRole('button', { name: 'Break It' }).click();
    await page.getByText(/Stolen: ₦0 of/).waitFor({ timeout: 60_000 });
    // The fixed judge's Board keeps earlier runs' lines (the newest as a paragraph, older ones as list items), so wait for one more.
    const board = page.getByRole('region', { name: 'Board' });
    const refused = board.getByText(/Same payment notice twice\. Refused/);
    const refusedBefore = await refused.count();
    await page.getByRole('button', { name: 'Duplicate webhook', exact: true }).click();
    await expect.poll(() => refused.count(), { timeout: 60_000 }).toBeGreaterThan(refusedBefore);
    await board.getByText('Same payment notice twice. Refused.', { exact: true }).waitFor({ timeout: 60_000 });
    for (const [w, h] of widths) {
        await page.setViewportSize({ width: w, height: h });
        await page.evaluate(() => window.scrollTo(0, 0));
        await page.screenshot({ path: `${shotsDir(app)}/heist-${w}${dark ? '-dark' : ''}.png`, fullPage: true });
        findings.push(...await checkScreen(page, app, `qa-heist${dark ? '-dark' : ''}`, w, h));
        findings.push(...await extra(page, 'heist', w));
        // overlap: the drawer must sit over the page without its controls overlapping each other
        const overlap = await page.evaluate(() => {
            const d = document.querySelector('#wk-drawer-breakit'); if (!d) return ['no #wk-drawer-breakit'];
            const els = [...d.querySelectorAll<HTMLElement>('button, a[href], input, textarea')].filter((e) => e.getBoundingClientRect().width > 0);
            const bad: string[] = [];
            for (let i = 0; i < els.length; i++) for (let j = i + 1; j < els.length; j++) {
                const a = els[i].getBoundingClientRect(), b = els[j].getBoundingClientRect();
                if (a.left < b.right - 1 && b.left < a.right - 1 && a.top < b.bottom - 1 && b.top < a.bottom - 1 && !els[i].contains(els[j]) && !els[j].contains(els[i])) bad.push(`"${(els[i].textContent ?? '').trim().slice(0, 18)}" over "${(els[j].textContent ?? '').trim().slice(0, 18)}"`);
            }
            return bad;
        });
        for (const o of overlap) findings.push({ screen: 'heist', width: w, kind: 'overlap', detail: o });
        out(`heist ${w} done`);
    }
    try { assertOnlyOwnHosts(hosts); } catch (e) { findings.push({ screen: 'all', width: 0, kind: 'third-party', detail: String(e).slice(0, 200) }); }
    for (const f of findings) out(`FINDING ${f.screen}@${f.width} ${f.kind}: ${f.detail}`);
    out(`TOTAL findings: ${findings.length} (base ${new URL(base()).host})`);
});

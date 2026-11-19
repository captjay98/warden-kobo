import type { Page } from '@playwright/test';
import { appendFileSync, mkdirSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { shotsDir } from './ui';

const here = dirname(fileURLToPath(import.meta.url));
const logDir = resolve(here, '../../docs/notes/walkthrough-log');

/**
 * Task 14.3 walkthrough log. Every step the browser performed is appended as one markdown row, in the order it ran, with
 * the page's own text as evidence. The rows land in docs/notes/walkthrough-log/ (local, gitignored); nothing here is asserted by a
 * unit test: a step is listed only after the browser did it and the page showed the result.
 */
export function walkLog(app: string, label: string) {
    mkdirSync(logDir, { recursive: true });
    const file = `${logDir}/${app}-${label}.md`;
    writeFileSync(file, '');
    let n = 0;
    return {
        step: (what: string, saw: string, shot?: string) => { n++; appendFileSync(file, `| ${n} | ${what} | ${saw.replace(/\|/g, '/').replace(/\s+/g, ' ').slice(0, 220)} | ${shot ? '`' + shot + '`' : ''} |\n`); },
        shot: async (page: Page, stem: string) => {
            mkdirSync(shotsDir(app), { recursive: true });
            const name = `W-${stem}-${label}.png`;
            await page.screenshot({ path: `${shotsDir(app)}/${name}` });
            return name;
        },
    };
}

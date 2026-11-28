import { sess, go, shot, browser } from './ui6.mjs';
const p = await sess('08030000004'); await go(p, '#/lettings/MG-KD-10BE5F/lock', 3500);
await p.getByText('Decline this draft').last().click(); await p.waitForTimeout(3000); await shot(p, 'm-decline');
await browser.close();

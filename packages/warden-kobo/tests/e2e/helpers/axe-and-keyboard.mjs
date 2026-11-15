// Playwright helper shared by both apps (design 18.8): axe-core with zero AA violations, then a keyboard-only pass that
// Tabs through every actionable control and checks each shows a visible focus indicator.
//
//   import { axeAndKeyboardPass } from '../../packages/warden-kobo/tests/e2e/helpers/axe-and-keyboard.mjs';
//   await axeAndKeyboardPass(page);
//
// Needs `@axe-core/playwright` in the app that runs it.

export async function axeAndKeyboardPass(page, { exclude = [] } = {}) {
    const { default: AxeBuilder } = await import('@axe-core/playwright');
    let builder = new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']);
    for (const selector of exclude) {
        builder = builder.exclude(selector);
    }
    const { violations } = await builder.analyze();
    if (violations.length > 0) {
        const summary = violations.map((v) => `${v.id} (${v.nodes.length}): ${v.help}`).join('\n');
        throw new Error(`axe found ${violations.length} AA violations:\n${summary}`);
    }

    const controls = await page.locator('a[href], button:not([disabled]), input:not([type=hidden]):not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])').count();
    const missing = [];
    await page.evaluate(() => document.activeElement && document.activeElement.blur());
    for (let i = 0; i < controls; i++) {
        await page.keyboard.press('Tab');
        const info = await page.evaluate(() => {
            const el = document.activeElement;
            if (!el || el === document.body) return null;
            const s = getComputedStyle(el);
            const outlined = s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) > 0;
            const shadowed = s.boxShadow !== 'none';
            return { name: el.getAttribute('aria-label') || el.textContent.trim().slice(0, 40) || el.tagName, visible: outlined || shadowed };
        });
        if (info && !info.visible) missing.push(info.name);
    }
    if (missing.length > 0) {
        throw new Error(`No visible focus indicator on: ${missing.join(', ')}`);
    }
}

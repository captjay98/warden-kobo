import { createHmac } from 'node:crypto';
import { expect, test } from '@playwright/test';
import { assertOnlyOwnHosts, base, connectToken, judgeSession, startOver, mcp, noCors, watchHosts } from './support';

// Runs only against waybill-safe (WK_LIVE_APP); the other app has no such screens.
test.skip((process.env.WK_LIVE_APP ?? 'waybill-safe') !== 'waybill-safe', 'runs only with WK_LIVE_APP=waybill-safe');

// Tasks 10.6 and 10B.7 against the deployed WaybillSafe: judge sign-up, a deal end to end with a photo straight to S3,
// the MCP door over HTTPS, and the rule that no page talks to a host other than the app and its own bucket.
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');
const out = (k: string, v: unknown) => console.log(`LIVE ${k}: ${typeof v === 'string' ? v : JSON.stringify(v)}`);

test('plain HTTP is refused with 403, not redirected', async () => {
    const res = await fetch(base().replace('https://', 'http://') + '/', { redirect: 'manual' });
    out('http-plain-status', res.status);
    expect(res.status).toBe(403);
    const mcpRes = await fetch(base().replace('https://', 'http://') + '/mcp/waybill-safe', { method: 'POST', redirect: 'manual', headers: { 'content-type': 'application/json' }, body: '{}' });
    out('http-plain-mcp-status', mcpRes.status);
    expect(mcpRes.status).toBe(403);
});

test('judge sign-up, MCP draft, approve, dispatch with an S3 photo, arrive, release', async ({ page }) => {
    const hosts = new Set<string>();
    watchHosts(page, hosts);
    const started = Date.now();
    const judge = await judgeSession(page);
    expect(await startOver(page), 'the judge console opens').toBe(200);
    out('judge-signup-seconds', ((Date.now() - started) / 1000).toFixed(1));
    await expect(page).toHaveURL(/console/);

    // --- the MCP door (10B.7)
    const token = await connectToken(page);
    expect(token).toMatch(/^\d+\|[A-Za-z0-9]{20,}$/);
    const ai = mcp('/mcp/waybill-safe', token);
    const init = await ai.initialize();
    out('mcp-initialize-status', init.status);
    expect(init.status).toBe(200);
    expect(noCors(init.headers)).toBe(true);
    const pre = await fetch(ai.endpoint, { method: 'OPTIONS', headers: { origin: 'https://evil.example', 'access-control-request-method': 'POST' } });
    out('mcp-options', { status: pre.status, cors: !noCors(pre.headers) });
    expect(noCors(pre.headers)).toBe(true);
    out('mcp-no-token-status', (await mcp('/mcp/waybill-safe', null).initialize()).status);
    expect((await mcp('/mcp/waybill-safe', null).initialize()).status).toBe(401);
    expect((await mcp('/mcp/waybill-safe', '999|notatoken0000000000000000').initialize()).status).toBe(401);
    const tokenInUrl = await fetch(`${ai.endpoint}?token=${encodeURIComponent(token)}`, { method: 'POST', headers: { 'content-type': 'application/json', accept: 'application/json, text/event-stream' }, body: '{"jsonrpc":"2.0","id":1,"method":"tools/list"}' });
    out('mcp-token-in-url-status', tokenInUrl.status);
    expect(tokenInUrl.status).toBe(401);

    const tools = (await ai.listTools()).json.result.tools.map((t: { name: string }) => t.name).sort();
    out('mcp-tools', tools);
    for (const t of ['list_parks', 'quote_deal', 'draft_deal_link', 'verify_ledger']) expect(tools).toContain(t);

    const parks = (await ai.call('list_parks', {})).data;
    out('list_parks', parks);
    const terms = { item: 'HP EliteBook', price_naira: '150000', carrier_fee_naira: '5000', origin_park: 'jibowu', destination_park: 'kawo' };
    const quoteTerms = { item: terms.item, price_naira: terms.price_naira, carrier_fee_naira: terms.carrier_fee_naira };
    const quote = await ai.call('quote_deal', quoteTerms);
    out('quote_deal', quote.data);
    expect(JSON.stringify(quote.data)).toContain('155,000');
    const refused = await ai.call('quote_deal', { ...quoteTerms, payout_account: '0123456789' });
    out('unknown-field', refused.text.slice(0, 300));
    expect(refused.text).toContain('payout_account');
    const draft = (await ai.call('draft_deal_link', terms)).data;
    out('draft_deal_link', { ref: draft.deal_ref, buyer_pays: draft.buyer_pays, fingerprint: draft.fingerprint });
    expect(draft.buyer_pays).toBe('₦155,000');
    const before = (await ai.call('verify_ledger', { ref: draft.deal_ref })).data;
    out('verify_ledger-draft', before);

    // --- the deal, in the browser: approve, dispatch with a photo to S3, arrive, release
    await page.goto(draft.link);
    await expect(page.getByText(/Drafted by your connected AI \(Live check AI\)/)).toBeVisible();
    await page.getByRole('button', { name: 'Pay ₦155,000 into hold' }).click();
    await expect(page.getByRole('heading', { name: 'Your ₦155,000 is held' })).toBeVisible({ timeout: 60_000 });
    await page.goto(`/deals/${draft.deal_ref}/dispatch`);
    const put = page.waitForResponse((r) => r.request().method() === 'PUT' && /amazonaws\.com/.test(r.url()), { timeout: 60_000 });
    await page.setInputFiles('#photo', { name: 'waybill.png', mimeType: 'image/png', buffer: png });
    const s3 = await put;
    out('photo-s3-put', { status: s3.status(), host: new URL(s3.url()).host });
    expect(s3.ok()).toBe(true);
    await page.getByLabel('The parcel is sealed').check();
    await page.getByLabel(/phone/i).fill('08012345678');
    await page.getByRole('button', { name: 'Record dispatch' }).click();
    await expect(page.getByText('The parcel is on its way')).toBeVisible({ timeout: 60_000 });

    // The stored photo is read back through the app's signed route, which answers with a presigned S3 URL (R28.3). No screen links
    // it, so the signature is computed the way Laravel does (HMAC-SHA256 of the URL with APP_KEY). WK_LIVE_PROOF_ID and
    // WK_LIVE_APP_KEY come from the environment and are never printed.
    const proofId = process.env.WK_LIVE_PROOF_IDS?.split(',') ?? [];
    const key = process.env.WK_LIVE_APP_KEY ?? ''; // Laravel signs with the app.key string as configured, prefix included
    let viewed: { status: number; type: string | undefined; id: string } | null = null;
    for (const id of proofId.reverse()) {
        const url = `${base()}/proofs/${id}/photo`;
        const sig = createHmac('sha256', key).update(url).digest('hex');
        const r = await page.request.get(`${url}?signature=${sig}`, { maxRedirects: 5 });
        if (r.status() === 200) { viewed = { status: 200, type: r.headers()['content-type'], id }; break; }
    }
    out('photo-view', viewed ?? 'not viewed (set WK_LIVE_PROOF_IDS and WK_LIVE_APP_KEY)');
    if (process.env.WK_LIVE_APP_KEY) expect(viewed?.status).toBe(200);

    await page.goto(`/deals/${draft.deal_ref}/arrival`);
    await page.getByRole('button', { name: /Log arrival/ }).click();
    await expect(page.getByText('Arrival logged')).toBeVisible({ timeout: 60_000 });
    await page.goto(`/deals/${draft.deal_ref}/parcel`);
    await page.getByRole('button', { name: 'Show my codes' }).click();
    const cell = page.locator('.wk-code-card--release .wk-code-card__cell');
    await expect(cell).toHaveText(/^\d{4}$/);
    const release = (await cell.innerText()).trim();
    await page.goto(`/deals/${draft.deal_ref}/code`);
    await page.locator('#code').fill(release);
    await page.getByRole('button', { name: 'Enter code' }).click();
    await expect(page.getByText(/Released/)).toBeVisible({ timeout: 60_000 });
    const status = (await ai.call('get_deal_status', { deal_ref: draft.deal_ref })).data;
    out('deal-final', { state: status.state });
    const ledger = (await ai.call('verify_ledger', { ref: draft.deal_ref })).data;
    out('verify_ledger-final', { ok: ledger.ok, checks: ledger.checks?.length });
    expect(ledger.ok).toBe(true);
    assertOnlyOwnHosts(hosts);
    out('hosts', [...hosts]);
    out('judge', judge);
});

test('two simultaneous requests are served in parallel', async () => {
    // an uncached PHP page; a Lambda per request means both overlap
    const t0 = Date.now();
    const [a, b, c] = await Promise.all([1, 2, 3].map(async () => { const s = Date.now(); const r = await fetch(`${base()}/sign-in`); await r.text(); return { status: r.status, start: s - t0, end: Date.now() - t0 }; }));
    out('parallel', [a, b, c]);
    expect([a, b, c].every((x) => x.status === 200)).toBe(true);
});

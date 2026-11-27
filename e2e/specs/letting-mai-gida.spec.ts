import { mkdirSync } from 'node:fs';
import { expect, test, type Browser, type Page } from '@playwright/test';
import { screenText } from '../support/flutter';
import { bankTransferLands, fill, open, otpFor, see, sql, tap } from '../support/flutter';

// The real Flutter Web app against the real Laravel /api/v1, end to end (no fakes, no direct API calls by the people):
// a landlord, their agent and a tenant each sign up in the app, the landlord verifies the bank account and the
// property and links the agent, posts the flat, the tenant one-tap locks it, the landlord signs the deed, the tenant
// checks out, the bank transfer lands, the landlord marks the flat ready, the agent confirms the keys on site, the
// tenant reads the codes and the agent enters the release code. Outside the app the harness only reads the simulated
// SMS code and plays the bank's signed webhook.

test.setTimeout(240_000);

const run = Date.now().toString(36).slice(-5);
const phone = (n: number) => `0803${String(Date.now() % 1_000_000).padStart(6, '0')}${n}`.slice(0, 11);

async function member(browser: Browser, baseURL: string, role: 'Tenant' | 'Landlord' | 'Agent', name: string, number: string): Promise<Page> {
    const context = await browser.newContext({ baseURL, viewport: { width: 390, height: 844 } });
    const page = await context.newPage();
    const errors: string[] = [];
    page.on('pageerror', (e) => errors.push(e.message));
    (page as unknown as { errors: string[] }).errors = errors;

    await open(page, '/auth/sign-up');
    await tap(page, role);
    await fill(page, 'Full name', name);
    await fill(page, 'Nigerian phone', number);
    await fill(page, 'Password', 'correct-horse-staple');
    await tap(page, 'Continue with SMS code');
    await see(page, 'Enter 6-digit SMS code');
    await fill(page, 'SMS code', otpFor(`+234${number.slice(1)}`));
    await tap(page, 'Confirm number');
    await see(page, 'Explore Flats');
    return page;
}

async function bank(page: Page, bankLabel: string, nuban: string, nin: string, holder: string): Promise<void> {
    await open(page, '/verify/bank');
    await tap(page, bankLabel);
    await fill(page, '10-digit NUBAN', nuban);
    await fill(page, '11-digit NIN', nin);
    await fill(page, 'Account name', holder);
    await tap(page, 'Save verified bank account');
    await see(page, 'Continue to property proof');
}

test('a full letting in the Flutter Web app, from three sign-ups to the release code', async ({ browser }, info) => {
    const baseURL = info.project.use.baseURL!;
    const numbers = { landlord: phone(1), agent: phone(2), tenant: phone(3) };
    const title = `2-bed flat ${run}`;

    const landlord = await member(browser, baseURL, 'Landlord', `Landlord ${run}`, numbers.landlord);
    const agent = await member(browser, baseURL, 'Agent', `Agent ${run}`, numbers.agent);
    const tenant = await member(browser, baseURL, 'Tenant', `Tenant ${run}`, numbers.tenant);

    // The landlord verifies the bank account (NUBAN + NIN, sandbox holder names) and the property (prepaid meter).
    await bank(landlord, 'GTBank', '0123456789', '12345678901', 'Aisha Bello');
    await open(landlord, '/verify/property');
    await fill(landlord, 'Prepaid electricity meter number', `04112233${run.replace(/\D/g, '').padEnd(4, '7').slice(0, 4)}`);
    await tap(landlord, 'Bind meter to this flat');
    await see(landlord, 'Continue to Explore');
    await bank(agent, 'UBA', '0987654321', '12345678902', 'Folake Adeyemi');

    // The landlord invites the agent in Settings; the agent accepts in their own Settings.
    await open(landlord, '/settings');
    await fill(landlord, "Agent's phone number", numbers.agent);
    await tap(landlord, 'Invite my agent');
    await see(landlord, 'Invite sent');
    await open(agent, '/settings');
    await tap(agent, 'Accept');
    await see(agent, /now .* agent/);

    // The landlord posts the flat in one step.
    await open(landlord, '/explore/post');
    await fill(landlord, 'Listing title', title);
    await fill(landlord, 'City', 'Kaduna');
    await fill(landlord, 'Street address', '12 Kachia Road');
    await fill(landlord, 'Bedrooms', '2');
    await fill(landlord, 'Annual rent', '1200000');
    await fill(landlord, 'Agency fee', '120000');
    await fill(landlord, 'Legal fee', '0');
    await fill(landlord, 'Caution deposit', '0');
    await tap(landlord, 'Post my flat');
    await see(landlord, 'Back to Explore');

    // The tenant finds it on Explore and one-tap locks it.
    await open(tenant, '/explore');
    await tap(tenant, 'Kaduna'); // the Explore tab keeps its list between visits; picking a state fetches the current one
    await tap(tenant, title);
    await see(tenant, '₦1,320,000');
    await tap(tenant, 'One-tap lock this flat');
    await see(tenant, /Locked — deed MG-KD-[A-Z0-9]+ drafted/);
    const ref = sql(`select ref from lettings where listing_id = (select id from listings where title = '${title}') order by id desc limit 1`);
    expect(ref).toMatch(/^MG-KD-/);

    // The landlord signs the exact deed.
    await open(landlord, `/lettings/${ref}/lock`);
    await tap(landlord, 'Lock account & approve');
    await see(landlord, 'Deed signed');

    // The tenant reads the deed, opens the bank transfer, and the transfer lands (the bank's own signed webhook).
    await open(tenant, `/lettings/${ref}/deed`);
    await tap(tenant, 'Continue to bank transfer');
    await see(tenant, /I have sent ₦1,320,000/);
    await bankTransferLands(baseURL, ref);
    await tap(tenant, /I have sent ₦1,320,000/);
    await see(tenant, 'Rent is held');
    expect(sql(`select state from escrow_deals where id = (select deal_id from lettings where ref = '${ref}')`)).toBe('funded');

    // Handover: the landlord marks the flat ready; the agent, at the flat, confirms the keys.
    await open(landlord, `/lettings/${ref}/keys-ready`);
    await tap(landlord, 'Mark keys ready for inspection');
    await see(landlord, 'Keys already marked ready');
    await open(agent, `/lettings/${ref}/keypad`);
    await tap(agent, 'The keys are at the flat');
    await see(agent, 'Tap the release code');

    // The tenant opens their codes; the release code is the first of the two four-digit codes on the screen.
    await open(tenant, `/lettings/${ref}/codes`);
    await see(tenant, 'Release');
    const codes = (await tenant.locator('flt-semantics').allTextContents()).join(' ').match(/\b\d{4}\b/g) ?? [];
    expect(codes.length, 'two codes on the tenant screen').toBeGreaterThanOrEqual(2);
    const release = codes[0];

    // The tenant reads it out; the agent keys it in.
    for (const digit of release) await tap(agent, new RegExp(`^${digit}$`));
    await see(agent, 'Released · Both paid');

    // The money went where the deed said: rent to the landlord, the capped fee to the agent, nothing stolen.
    const credit = (who: string) => Number(sql(`select coalesce(sum(e.amount_minor),0) from kobo_entries e join kobo_accounts a on a.id = e.account_id where a.ref = 'user:' || (select id from users where phone = '${who}') and e.direction = 'credit'`));
    expect(sql(`select state from escrow_deals where id = (select deal_id from lettings where ref = '${ref}')`)).toBe('completed_released');
    expect(credit(`+234${numbers.landlord.slice(1)}`)).toBe(120_000_000);
    expect(credit(`+234${numbers.agent.slice(1)}`)).toBe(12_000_000);

    // Sweep: every screen of the app, with a real letting behind it, at a phone and a desktop width. None may crash, draw blank,
    // show an error string or scroll sideways. The tenant is the signed-in person; screens meant for another role still render.
    const listingId = sql(`select id from listings where title = '${title}'`);
    const routes = ['/explore', '/explore/post', `/explore/${listingId}`, '/holds', '/check', '/inbox', '/settings', '/lettings/new',
        `/lettings/${ref}/lock`, `/lettings/${ref}/deed`, `/lettings/${ref}/checkout`, `/lettings/${ref}/keys-ready`,
        `/lettings/${ref}/codes`, `/lettings/${ref}/keypad`, `/lettings/${ref}/dispute`, `/lettings/${ref}/resolve`, `/lettings/${ref}/receipt`,
        '/verify/bank', '/verify/property', '/auth/sign-in', '/auth/sign-up', '/invite/not-a-real-token'];
    const shots = '../docs/ui/flutter-web';
    mkdirSync(shots, { recursive: true });
    const problems: string[] = [];
    for (const [width, height] of [[390, 844], [1280, 800]]) {
        await tenant.setViewportSize({ width, height });
        for (const route of routes) {
            await open(tenant, route);
            await tenant.waitForTimeout(1200);
            const text = await screenText(tenant);
            const sideways = await tenant.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
            if (text.length < 20) problems.push(`${width} ${route}: blank`);
            if (/exception|type '|null check|unhandled|stack trace|RenderFlex/i.test(text)) problems.push(`${width} ${route}: error text: ${text.slice(0, 200)}`);
            if (sideways > 1) problems.push(`${width} ${route}: scrolls sideways by ${sideways}px`);
            await tenant.screenshot({ path: `${shots}/${width}${route.replace(/[^a-z0-9]+/gi, '-').replace(ref, 'REF')}.png` });
        }
    }
    expect(problems, 'sweep problems').toEqual([]);

    for (const p of [landlord, agent, tenant]) expect((p as unknown as { errors: string[] }).errors, 'page errors').toEqual([]);
});

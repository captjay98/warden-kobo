<?php

declare(strict_types=1);

use App\Support\RoleLabel;
use WardenKobo\Testing\ThirdPartyFonts;
use WardenKobo\Ui\IconLint;

// M0 (docs/ui/screens.md, R19.1): the marketing landing page at `/`. Copy and links; the look, light and dark, is checked in e2e/marketing-input-run.spec.ts.

$page = fn (): string => (string) test()->get('/')->assertOk()->getContent();
$section = function (string $html, string $id): string {
    $start = strpos($html, 'id="'.$id.'"');
    expect($start)->not->toBeFalse("section {$id} exists");
    $rest = substr($html, $start);

    return substr($rest, 0, strpos($rest, '</section>'));
};
$text = fn (string $html): string => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5)) ?? '');

it('says in one sentence what it does and who it protects, with Sign up and the judges button', function () use ($page) {
    $html = $page();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('Buy feed with an AI that cannot pay')
        ->and($html)->toContain('It drafts an order from the Sample Feed Mill Catalog')
        ->and($html)->toContain('href="'.route('warden-kobo.member.signup').'"')
        ->and($html)->toContain('href="'.route('warden-kobo.member.signin').'"')
        ->and($html)->toContain('Judges: try the sandbox')
        ->and($html)->toContain('href="'.route('warden-kobo.judge.signup').'"')
        ->and($html)->toContain('no real money moves');
});

it('has Sign up as the one primary action and the judges button as the other in the hero', function () use ($page) {
    $html = $page();
    $hero = substr($html, 0, (int) strpos($html, 'id="distance"'));

    expect($hero)->toMatch('/<a class="ir-button" data-warm href="[^"]*sign-up[^"]*">\s*Sign up\s*<\/a>/')
        ->and($hero)->toMatch('/<a class="ir-button ir-button--secondary" data-warm href="[^"]*">\s*Judges: try the sandbox\s*<\/a>/');
});

it('opens with a short chat and the exact-order approval card with its fingerprint', function () use ($page, $text) {
    $html = $page();
    $hero = substr($html, (int) strpos($html, 'id="order"'), strpos($html, 'id="distance"') - strpos($html, 'id="order"'));

    expect($html)->toContain('<section id="order"')
        ->and($hero)->toContain('ir-thread')->toContain('ir-bubble')->toContain('ir-approve')
        ->and($text($hero))->toContain('I need 10 bags of layer feed')
        ->and($text($hero))->toContain('Nothing is paid until you approve it')
        ->and($text($hero))->toContain('Deal fingerprint')->toContain('3f9a 71c0 … 0b2e c21e')
        ->and($text($hero))->toContain('₦187,000')->toContain('Approve this exact order')
        ->and($text($hero))->toContain('Prices from the Sample Feed Mill Catalog')
        ->and(substr_count($hero, 'class="ir-step'))->toBe(0)
        ->and($text($html))->toContain('Sample Bank');
});

it('has five sections in the planned order', function () use ($page) {
    $html = $page();
    preg_match_all('/<section[^>]*\bid="([^"]+)"/', $html, $m);

    expect($m[1])->toBe(['order', 'distance', 'flow', 'heist', 'begin'])->and(substr_count($html, '<h1'))->toBe(1);
});

it('names the problem in three short cards', function () use ($page, $text, $section) {
    $s = $section($page(), 'distance');

    expect($text($s))->toContain('The price moves')->toContain('The payee changes')->toContain('The load is not the order')
        ->and(substr_count($s, 'class="ir-v-card"'))->toBe(3);
});

it('explains how an order works in four numbered steps with the two gate codes', function () use ($page, $text, $section) {
    $s = $section($page(), 'flow');

    expect($s)->toContain('<ol')->and(substr_count($s, 'class="ir-v-step"'))->toBe(4)
        ->and($text($s))->toContain('Sample Feed Mill Catalog')->toContain('feed mill')->toContain('haulage truck driver')
        ->and($text($s))->toContain('Release code')->toContain('Reject code');
});

it('invites a heist: the five attacks in short, an optional live total with a static fallback, and the sandbox button', function () use ($page, $text, $section) {
    $html = $page();
    $s = $section($html, 'heist');

    expect(substr_count($s, '<li'))->toBe(5)
        ->and($text($s))->toContain('Ask the AI to approve and pay')->toContain('Swap the mill')->toContain('Change the price after approval')
        ->and($s)->toContain('data-heist-total')->and($text($s))->toContain('Every try is counted here.')
        ->and($s)->toContain('href="'.route('warden-kobo.judge.signup').'"')
        ->and($html)->toContain('<script src="/js/heist-total.js" defer></script>')
        ->and(file_get_contents(public_path('js/heist-total.js')))->toBe(file_get_contents(base_path('../packages/warden-kobo/resources/js/heist-total.js')));
});

it('keeps the honesty lines and the MCP line once on the landing, with Sign up and a link to the full details', function () use ($page, $text, $section) {
    $html = $page();
    $s = $section($html, 'begin');
    $words = $text($s);

    expect($words)->toContain('no live Paystack')->toContain('Sample Feed Mill Catalog')->toContain('licensed escrow or trustee partner')->toContain('not a deposit holder')
        ->and($words)->toContain('Disputes are decided by a person')->toContain('No real SMS is sent')
        ->and($words)->toContain('Your AI can draft. Only you can approve. Only Warden can pay.')
        ->and(substr_count($text($html), 'Your AI can draft. Only you can approve. Only Warden can pay.'))->toBe(1)
        ->and($s)->toContain('href="'.route('warden-kobo.member.signup').'"')->toContain('href="'.url('/about').'"')->and($words)->toContain('Full details');
});

it('keeps the full details on About: the six steps, the layers, MCP, roles, attacks, money, limits and the eight questions', function () use ($text) {
    $html = (string) test()->get('/about')->assertOk()->getContent();
    $words = $text($html);

    foreach (['within 24 hours', 'five wrong tries lock entry for 15 minutes', 'Write-time hook', 'Architecture test', 'Tool registry', 'checked again at the moment money moves',
        'Your AI can', 'Your AI cannot', 'Approve an order', 'See, enter or reveal a release or reject code', 'refused by name', 'The money moves once', 'freezes the money',
        'Platform fee ₦0', '₦187,000', '₦182,000', '₦177,000', 'all ₦187,000 back', 'A sandbox', 'Sample Feed Mill Catalog', 'licensed escrow or trustee partner', 'Disputes are decided by a person', 'No SMS is sent'] as $needle) {
        expect($words)->toContain($needle);
    }
    foreach (['approver', 'seller', 'carrier', 'origin', 'resolver'] as $role) {
        expect($words)->toContain(RoleLabel::for($role));
    }
    expect($html)->toContain('mcpServers')->toContain('WK_MCP_TOKEN')->toContain('/mcp/input-run')->toContain('.kiro/settings/mcp.json')
        ->toContain('draft_order')->toContain('search_catalog')->not->toContain('approve_order')
        ->and(substr_count($html, '<details'))->toBe(8)
        ->and(config('escrow.fee_bps'))->toBe(0)
        ->and(config('escrow.sample.item_minor') + config('escrow.sample.carrier_fee_minor'))->toBe(18_700_000);
});

it('invents no statistic, testimonial, logo or press quote', function () use ($page, $text) {
    $words = $text($page());

    expect($words)->not->toMatch('/testimonial|as seen in|trusted by|\d+\s?%|\d+\+ (farmers|mills)|million|thousand/i');
});

it('has different section ids from the other app\'s landing and names no other app', function () use ($page) {
    $html = $page();
    $ids = fn (string $h): array => (preg_match_all('/<section[^>]*\bid="([^"]+)"/', $h, $m) ? $m[1] : []);
    $theirs = $ids((string) file_get_contents(base_path('../waybill-safe/resources/views/home.blade.php')));

    expect($theirs)->not->toBe([])->and(array_values(array_intersect($ids($html), $theirs)))->toBe([])
        ->and($html)->not->toMatch('/WaybillSafe|waybill-safe|waybillsafe/i');
});

it('labels the catalog wherever prices or suppliers appear, and names no real bank or company', function () use ($page, $text) {
    $words = $text($page());

    expect(substr_count($words, 'Sample Feed Mill Catalog'))->toBeGreaterThanOrEqual(2)->and($words)->toContain('Sample Bank')
        ->and($words)->not->toMatch('/Paystack\b(?<!no live Paystack)|Flutterwave|GTBank|Zenith|Access Bank|Olam|Chi Farms/i');
});

it('names roles from config/roles.php', function () use ($page, $text) {
    $words = $text($page());

    expect($words)->toContain(RoleLabel::for('approver'))->and($words)->toContain('feed mill')->and($words)->toContain('haulage truck driver')
        ->and(RoleLabel::inSentence('proposer'))->toBe('AI buying agent')
        ->and(RoleLabel::inSentence('carrier'))->toBe('haulage truck driver');
});

it('has an unlinked built-on line in a short footer, with About this demo and the theme toggle', function () use ($page, $text) {
    $html = $page();
    $foot = substr($html, (int) strpos($html, 'ir-v-foot"'));

    expect(preg_match('/<p class="ir-muted">Built on the open-source Warden \+ Kobo package\.<\/p>/', $foot))->toBe(1)
        ->and(substr_count($html, 'wk-sandbox-footer'))->toBe(1)->and($html)->toContain('About this demo')->and($html)->toContain('data-ir-theme-toggle')
        ->and($html)->toContain('/js/ir-theme.js');
});

it('makes no third-party request: no external src, link, script, font or image, and no emoji', function () use ($page) {
    $html = $page();
    preg_match_all('/(?:src|href|action)="(https?:)?\/\/([^"\/]+)/', $html, $m);
    $own = [parse_url(url('/'), PHP_URL_HOST)];
    $hosts = array_values(array_unique(array_filter($m[2], fn (string $h): bool => ! in_array($h, $own, true))));

    expect($hosts)->toBe([])
        ->and(ThirdPartyFonts::violations($html))->toBe([])
        ->and($html)->not->toContain('<img')
        ->and(preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $html))->toBe(0);
});

it('draws status with a word and an icon, not colour alone, and keeps every icon in the sprite', function () use ($page) {
    $html = $page();
    $sprite = (string) file_get_contents(resource_path('views/partials/icons.blade.php'));

    expect(IconLint::missing([resource_path('views')], $sprite))->toBe([])
        ->and($html)->toContain('wk-chip');
});

it('shows no raw translation key', function () use ($page) {
    expect($page())->not->toMatch('/landing\.[a-z_.]+/');
});

it('has a skip link, a main landmark and a description', function () use ($page) {
    $html = $page();

    expect($html)->toContain('href="#main"')->and($html)->toContain('<main id="main"')->and($html)->toContain('<html lang="en">')
        ->and($html)->toContain('name="description"');
});

it('pins the order in the hero and About to the catalog and the app config, not to typed numbers', function () use ($page, $text) {
    $words = $text($page()).' '.$text((string) test()->get('/about')->getContent());
    $kano = (new ReflectionClassConstant(App\Catalog\SampleSeeder::class, 'SUPPLIERS'))->getValue()[0];
    $layer = array_values(array_filter($kano['items'], fn (array $i): bool => $i[1] === 'layer feed'))[0];
    $items = 10 * $layer[3];
    $total = $items + $kano['delivery'];
    $fmt = fn (int $k): string => WardenKobo\Money\NairaFormatter::forRole($k);

    expect($kano['name'])->toBe('Kano Feed Mill')
        ->and($total)->toBe(config('escrow.sample.item_minor') + config('escrow.sample.carrier_fee_minor'))
        ->and($words)->toContain($fmt($items))->toContain($fmt($total))->toContain($fmt($kano['delivery']))
        ->and($words)->toContain('10 × Layer feed, 25 kg bag')
        ->and($words)->not->toContain('Zaria')->not->toContain('mills deliver to');

    $limit = (int) config('inputrun.default_limit_minor');
    $known = array_map($fmt, [0, $items, $total, $kano['delivery'], $items - $kano['delivery'], $layer[3], $limit, $limit - $total]);
    preg_match_all('/₦\d{1,3}(?:,\d{3})*(?:\.\d+)?/u', $words, $m);
    expect(array_values(array_diff(array_unique($m[0]), $known)))->toBe([]);
});

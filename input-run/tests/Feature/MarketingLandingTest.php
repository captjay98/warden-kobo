<?php

declare(strict_types=1);

use App\Support\RoleLabel;
use WardenKobo\Testing\ThirdPartyFonts;
use WardenKobo\Ui\IconLint;

// M0 (docs/ui/screens.md, R19.1): the marketing landing page at `/`. Copy and links; the look, light and dark, is checked in e2e/marketing-input-run.spec.ts.

$page = fn (): string => (string) test()->get('/')->assertOk()->getContent();
$text = fn (string $html): string => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5)) ?? '');

it('says in one sentence what it does and who it protects, with Sign up, Sign in and the quiet judges link', function () use ($page) {
    $html = $page();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('Buy feed with an AI that cannot pay')
        ->and($html)->toContain('It drafts an order from the Sample Feed Mill Catalog')
        ->and($html)->toContain('href="'.route('warden-kobo.member.signup').'"')
        ->and($html)->toContain('href="'.route('warden-kobo.member.signin').'"')
        ->and($html)->toContain('Judges: try the sandbox')
        ->and($html)->toContain('href="'.route('warden-kobo.judge.signup').'"')
        ->and($html)->toContain('No real money moves');
});

it('has Sign up as the one primary action and Sign in as the secondary one', function () use ($page) {
    $html = $page();

    expect($html)->toMatch('/<a class="ir-button" data-warm href="[^"]*sign-up[^"]*">\s*Sign up\s*<\/a>/')
        ->and($html)->toMatch('/<a class="ir-button ir-button--secondary" href="[^"]*sign-in[^"]*">\s*Sign in\s*<\/a>/');
});

// M0 redesign (19 Nov 2026, owner review): the hero IS the product (the conversation and the exact-order approval card), then one
// plain statement of the rule with its three guards as quiet text, then the farm-gate moment as one short sequence. Mostly type.
it('opens with the conversation: the farmer\'s request, the agent\'s draft, and the exact-order approval card with its fingerprint', function () use ($page, $text) {
    $html = $page();
    $hero = substr($html, strpos($html, 'id="order"'), strpos($html, 'id="distance"') - strpos($html, 'id="order"'));

    expect($html)->toContain('<section id="order"')
        ->and($hero)->toContain('ir-thread')->toContain('ir-bubble')->toContain('ir-approve')
        ->and($text($hero))->toContain('I need 10 bags of layer feed')
        ->and($text($hero))->toContain('Nothing is paid until you approve it')
        ->and($text($hero))->toContain('Deal fingerprint')->toContain('3f9a 71c0 … 0b2e c21e')
        ->and($text($hero))->toContain('₦187,000')->toContain('Approve this exact order')
        ->and($text($hero))->toContain('Only the farmer can press this')
        ->and($text($hero))->toContain('Sample Feed Mill Catalog')
        ->and($text($html))->toContain('Sample Bank');
});

$section = function (string $html, string $id): string {
    $start = strpos($html, 'id="'.$id.'"');
    expect($start)->not->toBeFalse("section {$id} exists");
    $rest = substr($html, $start);

    return substr($rest, 0, strpos($rest, '</section>'));
};

it('is a full product page: twelve sections in the planned order', function () use ($page) {
    $html = $page();
    preg_match_all('/<section[^>]*\bid="([^"]+)"/', $html, $m);

    expect($m[1])->toBe(['order', 'distance', 'flow', 'drafts-only', 'own-ai', 'people', 'break-it', 'numbers', 'honest', 'questions', 'begin', 'package'])
        ->and(substr_count($html, '<h1'))->toBe(1);
});

it('names the problem in three plain columns, not cards', function () use ($page, $text, $section) {
    $s = $section($page(), 'distance');

    expect($text($s))->toContain('The price moves')->toContain('The payee changes')->toContain('The load is not the order')
        ->and(substr_count($s, '<li'))->toBe(3)->and($s)->not->toContain('<article')->not->toContain('ir-card');
});

it('explains how an order works in six numbered steps with the deadlines', function () use ($page, $text, $section) {
    $s = $section($page(), 'flow');

    expect($s)->toContain('<ol')->and(substr_count($s, '<li'))->toBe(6)
        ->and($text($s))->toContain('within 24 hours')->toContain('Sample Feed Mill Catalog')->toContain('five wrong tries lock entry for 15 minutes')
        ->and($text($s))->toContain('feed mill')->toContain('haulage truck driver');
});

it('leads with an AI that can draft but cannot pay, its three layers and the re-check at the moment money moves', function () use ($page, $text, $section) {
    $s = $section($page(), 'drafts-only');
    $words = $text($s);

    expect($words)->toContain('An AI that can draft but cannot pay')
        ->and($words)->toContain('Write-time hook')->toContain('Architecture test')->toContain('Tool registry')
        ->and($words)->toContain('checked again at the moment money moves')
        ->and($words)->toContain('The payee\'s account is the one you approved')
        ->and($words)->toContain('Your AI can draft. Only you can approve. Only Warden can pay.')
        ->and($s)->toContain('<table');
});

it('shows how to bring your own AI over MCP with the Kiro snippet shape and what the AI can and cannot do', function () use ($page, $text, $section) {
    $s = $section($page(), 'own-ai');
    $words = $text($s);

    expect($words)->toContain('Your AI can')->toContain('Your AI cannot')->toContain('Approve an order')->toContain('Move or release money')
        ->and($words)->toContain('See, enter or reveal a release or reject code')
        ->and($s)->toContain('mcpServers')->toContain('WK_MCP_TOKEN')->toContain('/mcp/input-run')->toContain('.kiro/settings/mcp.json')
        ->and($s)->toContain('draft_order')->toContain('search_catalog')
        ->and($s)->not->toContain('approve_order')->not->toContain('execute');
});

it('says what each person sees, with role labels from config/roles.php', function () use ($page, $text, $section) {
    $s = $section($page(), 'people');
    $words = $text($s);

    foreach (['approver', 'seller', 'carrier', 'origin', 'resolver'] as $role) {
        expect($words)->toContain(RoleLabel::for($role));
    }
    expect(substr_count($s, '<tr'))->toBe(6);
});

it('lists what can go wrong as a plain attempt-to-result table', function () use ($page, $text, $section) {
    $s = $section($page(), 'break-it');
    $words = $text($s);

    expect($s)->toContain('<table')->and(substr_count($s, '<tr'))->toBe(8)
        ->and($words)->toContain('Attempt')->toContain('Result')
        ->and($words)->toContain('refused by name')->toContain('The money moves once')->toContain('freezes the money');
});

it('states the money in plain numbers that match the reference order: fee 0, ₦187,000 held, ₦177,000 refunded', function () use ($page, $text, $section) {
    $s = $section($page(), 'numbers');
    $words = $text($s);

    expect($words)->toContain('Platform fee ₦0')->toContain('₦187,000')->toContain('₦182,000')->toContain('₦177,000')->toContain('₦5,000')
        ->and($words)->toContain('all ₦187,000 back')
        ->and(config('escrow.fee_bps'))->toBe(0)
        ->and(config('escrow.sample.item_minor') + config('escrow.sample.carrier_fee_minor'))->toBe(18_700_000);
});

it('is honest: sandbox, made-up catalog, licensed partner, a person decides disputes, with a link to About', function () use ($page, $text, $section) {
    $s = $section($page(), 'honest');
    $words = $text($s);

    expect($words)->toContain('A sandbox')->toContain('Sample Feed Mill Catalog')->toContain('licensed escrow or trustee partner')
        ->and($words)->toContain('Disputes are decided by a person')
        ->and($s)->toContain('href="'.url('/about').'"');
});

it('answers six to eight questions with native disclosures and no script', function () use ($page) {
    $s = $section = (string) $page();
    preg_match('/id="questions".*?<\/section>/s', $s, $m);

    expect(substr_count($m[0], '<details'))->toBeGreaterThanOrEqual(6)->toBeLessThanOrEqual(8)->and($m[0])->not->toContain('<script');
});

it('closes with Sign up, Sign in and the judges link, then a full footer with no other app named', function () use ($page, $text, $section) {
    $html = $page();
    $s = $section($html, 'begin');

    expect($s)->toContain('href="'.route('warden-kobo.member.signup').'"')->toContain('href="'.route('warden-kobo.member.signin').'"')
        ->and($s)->toContain('href="'.route('warden-kobo.judge.signup').'"')
        ->and($html)->toContain('class="ir-m-sitemap"')
        ->and(substr_count($html, '<footer'))->toBe(1)
        ->and($html)->not->toMatch('/WaybillSafe|waybill-safe|waybillsafe/i');
});

it('invents no statistic, testimonial, logo or press quote', function () use ($page, $text) {
    $words = $text($page());

    expect($words)->not->toMatch('/testimonial|as seen in|trusted by|\d+\s?%|\d+\+ (farmers|mills)|million|thousand/i');
});

it('does not share the section structure of the other app\'s landing page: different ids, no card grid, no step grid', function () use ($page) {
    $ids = function (string $html): array {
        preg_match_all('/<section[^>]*\bid="([^"]+)"/', $html, $m);

        return $m[1];
    };
    $html = $page();
    $mine = $ids($html);
    $theirs = $ids((string) file_get_contents(base_path('../waybill-safe/resources/views/home.blade.php')));

    expect($mine)->toBe(['order', 'distance', 'flow', 'drafts-only', 'own-ai', 'people', 'break-it', 'numbers', 'honest', 'questions', 'begin', 'package'])
        ->and($theirs)->not->toBe([])
        ->and(array_values(array_intersect($mine, $theirs)))->toBe([])
        ->and($html)->not->toContain('ir-m-steps')->not->toContain('ir-m-two')->not->toContain('ir-m-card')->not->toContain('<article')
        ->and(substr_count($html, 'ir-m-num'))->toBe(0);
});

it('labels the catalog wherever prices or suppliers appear, and names no real bank or company', function () use ($page, $text) {
    $html = $page();
    $words = $text($html);

    expect($words)->toContain('Sample Feed Mill Catalog')
        ->and(substr_count($words, 'Sample Feed Mill Catalog'))->toBeGreaterThanOrEqual(2)
        ->and($words)->toContain('Sample Bank')
        ->and($words)->not->toMatch('/Paystack|Flutterwave|GTBank|Zenith|Access Bank|Olam|Chi Farms/i');
});

it('names roles from config/roles.php', function () use ($page, $text) {
    $words = $text($page());

    expect($words)->toContain('farmer')->and($words)->toContain('feed mill')->and($words)->toContain('haulage truck driver')
        ->and(RoleLabel::inSentence('proposer'))->toBe('AI buying agent')
        ->and(RoleLabel::inSentence('carrier'))->toBe('haulage truck driver');
});

it('has an unlinked Built on Warden + Kobo line that names no other app', function () use ($page, $text) {
    $html = $page();
    $band = substr($html, strpos($html, 'id="package"'));
    $band = substr($band, 0, strpos($band, '</section>'));

    expect($text($band))->toContain('Built on Warden + Kobo')->toContain('open-source package')
        ->and($band)->not->toContain('<a ')
        ->and($html)->not->toMatch('/WaybillSafe|waybill-safe|waybillsafe/i');
});

it('keeps one footer line with About this demo and the theme toggle', function () use ($page) {
    $html = $page();

    expect(substr_count($html, 'wk-sandbox-footer'))->toBe(1)->and($html)->toContain('About this demo')->and($html)->toContain('data-ir-theme-toggle')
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

it('draws tool calls with the real MCP tool names and argument names, and no town, count or mill the catalog does not have', function () use ($page, $text) {
    $words = $text($page());
    $fields = [
        'search_catalog' => array_keys(app(App\Mcp\Tools\SearchCatalog::class)->fields()),
        'compare_offers' => array_keys(app(App\Mcp\Tools\CompareOffers::class)->fields()),
        'draft_order' => array_keys(app(App\Mcp\Tools\DraftOrder::class)->fields()),
    ];

    preg_match_all('/\b(search_catalog|compare_offers|draft_order)\(([^)]*)\)/', $words, $calls, PREG_SET_ORDER);
    expect(array_unique(array_column($calls, 1)))->toEqualCanonicalizing(['search_catalog', 'compare_offers', 'draft_order']);
    foreach ($calls as [, $tool, $args]) {
        preg_match_all('/\b([a-z_]+):/', preg_replace('/\{[^}]*\}/', '', $args), $names);
        expect(array_diff($names[1], $fields[$tool]))->toBe([], $tool);
    }

    $suppliers = (new ReflectionClassConstant(App\Catalog\SampleSeeder::class, 'SUPPLIERS'))->getValue();
    $towns = array_column($suppliers, 'city');
    expect($towns)->toContain('Kano')
        ->and($words)->not->toContain('Zaria')->not->toContain('mills deliver to')->not->toContain('Layer mash');
    foreach (['Kano Feed Mill', 'Ibadan Agro Feeds', 'Jos Grain & Feed'] as $mill) {
        expect(array_column($suppliers, 'name'))->toContain($mill);
    }
});

it('pins the order in the hero and the money section to the catalog and the app config, not to typed numbers', function () use ($page, $text) {
    $words = $text($page());
    $kano = (new ReflectionClassConstant(App\Catalog\SampleSeeder::class, 'SUPPLIERS'))->getValue()[0];
    $layer = array_values(array_filter($kano['items'], fn (array $i): bool => $i[1] === 'layer feed'))[0];
    $items = 10 * $layer[3];
    $total = $items + $kano['delivery'];
    $fmt = fn (int $k): string => WardenKobo\Money\NairaFormatter::forRole($k);

    expect($kano['name'])->toBe('Kano Feed Mill')
        ->and($total)->toBe(config('escrow.sample.item_minor') + config('escrow.sample.carrier_fee_minor'))
        ->and($words)->toContain($fmt($items))->toContain($fmt($total))->toContain($fmt($kano['delivery']))
        ->and($words)->toContain('10 × Layer feed, 25 kg bag')->toContain('Limit '.$fmt((int) config('inputrun.default_limit_minor')))
        ->and($words)->toContain($fmt($items - $kano['delivery']).' Haulage');

    // Every naira figure on the page is one the reference order produces.
    $limit = (int) config('inputrun.default_limit_minor');
    $known = array_map($fmt, [0, $items, $total, $kano['delivery'], $items - $kano['delivery'], $layer[3], $limit, $limit - $total]);
    preg_match_all('/₦\d{1,3}(?:,\d{3})*(?:\.\d+)?/u', $words, $m);
    expect(array_values(array_diff(array_unique($m[0]), $known)))->toBe([]);
});

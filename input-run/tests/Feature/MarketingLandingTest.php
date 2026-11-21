<?php

declare(strict_types=1);

use App\Support\RoleLabel;
use WardenKobo\Testing\ThirdPartyFonts;
use WardenKobo\Ui\IconLint;

// M0 landing v4 (docs/ui/screens.md, docs/ui/landing-v4/input-run-copy.md, R19.1): InputRun marketed to farmers who buy through the
// AI buying agent; judge words only in #sandbox and the heist. Copy and links; the look, light and dark, is checked in
// e2e/marketing-input-run.spec.ts. Amounts appear once, inside the Example card of #payout, pinned to the catalog and the planner.

beforeEach(fn () => \Livewire\Livewire::flushState());

$page = fn (): string => (string) test()->get('/')->assertOk()->getContent();
$section = function (string $html, string $id): string {
    $start = strpos($html, 'id="'.$id.'"');
    expect($start)->not->toBeFalse("section {$id} exists");
    $rest = substr($html, $start);

    return substr($rest, 0, strpos($rest, '</section>'));
};
$text = fn (string $html): string => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(preg_replace('/<script\b.*?<\/script>/is', ' ', $html) ?? ''), ENT_QUOTES | ENT_HTML5)) ?? '');
$example = function (string $html): string {
    expect(preg_match('/<div class="ir-v4-example"[^>]*data-example>.*?<!-- \/example -->/s', $html, $m))->toBe(1);

    return $m[0];
};
$ids = ['order', 'promise', 'agent', 'flow', 'payout', 'screens', 'people', 'local', 'checks', 'heist', 'sandbox', 'begin'];

it('names the category and the market in the hero, a plain sub-line, Sign up and the judges button', function () use ($page, $text, $section) {
    $html = $page();
    $hero = $section($html, 'order');

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and(__('landing.title'))->toBe('AI procurement for Nigerian farms, from feed mill to farm gate.')
        ->and($text($hero))->toContain('Tell the AI buying agent what your farm needs. It drafts the order, you approve it, and the mill is paid only after you count the bags at your gate.')
        ->and($text($hero))->toContain('Sandbox: no real money moves · Prices from the Sample Feed Mill Catalog')
        ->and(substr_count($text($hero), 'Real app · sandbox data'))->toBe(0)
        ->and($hero)->toMatch('/<a class="ir-button" data-warm href="[^"]*sign-up[^"]*">\s*Sign up\s*<\/a>/')
        ->and($hero)->toMatch('/<a class="ir-button ir-button--secondary" data-warm href="[^"]*judge\/signup[^"]*">\s*Judges: try the sandbox\s*<\/a>/')
        ->and($html)->toContain('href="'.route('warden-kobo.member.signin').'"');
});

it('shows only the farmer\'s phone in the hero: one image, loaded first, no proof strip', function () use ($page, $section) {
    $hero = $section($page(), 'order');
    preg_match_all('/<img\b[^>]*>/', $hero, $imgs);

    expect($imgs[0])->toHaveCount(1)
        ->and($imgs[0][0])->toContain('src="/images/landing/hero-phone.webp"')->toContain('fetchpriority="high"')->not->toContain('loading="lazy"')
        ->and($hero)->toContain('ir-v4-phone')->not->toContain('<dl')->not->toContain('ir-approve');
});

it('has twelve sections in the planned order, each with its own heading', function () use ($page, $ids) {
    $html = $page();
    preg_match_all('/<section[^>]*\bid="([^"]+)"/', $html, $m);

    expect($m[1])->toBe($ids)->and(substr_count($html, '<h1'))->toBe(1);
    foreach (array_slice($ids, 1) as $id) {
        expect($html)->toMatch('/<section id="'.$id.'"[^>]*aria-labelledby="'.$id.'-title"/')->and($html)->toMatch('/<h2 id="'.$id.'-title"/');
    }
});

it('never states the sample order as product fact: amounts only inside the one Example card, no judge framing outside #sandbox', function () use ($page, $text, $section, $example) {
    $html = $page();
    preg_match('/<div class="ir-v4-catalog" data-catalog>.*?<\/ul>/s', $html, $catalog);
    $rest = $text(str_replace([$example($html), $catalog[0], $section($html, 'sandbox')], '', $html));
    preg_match_all('/\balt="([^"]*)"/', $html, $alts);

    expect($rest)->not->toContain('₦')->not->toContain('Kano Feed Mill')->not->toMatch('/\b10 bags\b/')
        ->and(implode(' ', $alts[1]))->not->toContain('₦')
        ->and(strtolower($text($html)))->not->toMatch('/every judge starts|judge console/')
        ->and($text($example($html)))->toStartWith('Example · Sample Feed Mill Catalog')
        ->and($text($catalog[0]))->toStartWith('Sample Feed Mill Catalog')->not->toContain('₦');
});

it('types no deadline duration outside the Time Machine line', function () use ($page, $text, $section) {
    $html = $page();
    $outside = $text(str_replace($section($html, 'sandbox'), '', $html));

    expect($outside)->not->toMatch('/\b\d+\s*(hours?|hrs?|days?|h)\b/i')
        ->and($text($section($html, 'flow')))->toContain('Every step has a deadline')
        ->and($text($section($html, 'sandbox')))->toContain('Jump 24, 48 or 72 hours');
});

it('gives every image width, height, alt text and the webp file it names, lazy below the fold, under 600 KB in total', function () use ($page) {
    preg_match_all('/<img\b[^>]*>/', $page(), $imgs);
    $files = [];

    expect(count($imgs[0]))->toBe(9);
    foreach ($imgs[0] as $i => $tag) {
        expect($tag)->toMatch('/\bwidth="\d+"/')->and($tag)->toMatch('/\bheight="\d+"/')->and($tag)->toMatch('/\balt="[^"]{12,}"/')
            ->and($tag)->toMatch('/src="\/images\/landing\/[a-z0-9-]+\.webp"/');
        preg_match('/src="([^"]+)"/', $tag, $src);
        expect(public_path(ltrim($src[1], '/')))->toBeFile();
        [$w, $h] = getimagesize(public_path(ltrim($src[1], '/')));
        preg_match('/width="(\d+)"/', $tag, $tw);
        preg_match('/height="(\d+)"/', $tag, $th);
        expect([(int) $tw[1], (int) $th[1]])->toBe([$w, $h], $src[1]);
        if ($i >= 1) {
            expect($tag)->toContain('loading="lazy"')->not->toContain('fetchpriority');
        }
        $files[$src[1]] = filesize(public_path(ltrim($src[1], '/')));
    }
    expect(array_sum($files))->toBeLessThan(600 * 1024);
});

it('promises the mill, the driver and the farmer what each gets, on the route from depot to farm gate', function () use ($page, $text, $section) {
    $s = $section($page(), 'promise');

    expect(substr_count($s, 'class="ir-v4-stop"'))->toBe(3)->and($s)->toContain('<ol')
        ->and($text($s))->toContain(RoleLabel::for('seller'))->toContain(RoleLabel::for('carrier'))->toContain(RoleLabel::for('approver'))
        ->and($text($s))->toContain('Count every bag before the mill is paid');
});

it('keeps the agent story: it can shop but cannot pay, the catalog named, a refused field shown', function () use ($page, $text, $section) {
    $s = $section($page(), 'agent');

    expect($text($s))->toContain('An AI agent that can shop but cannot pay')->toContain('Search the Sample Feed Mill Catalog')
        ->and(substr_count($s, '<li'))->toBe(7)->and($text($s))->toContain('Approve an order')->toContain('Change a payout account')
        ->and($s)->toContain('src="/images/landing/agent-activity.webp"');
});

it('explains how InputRun works in four numbered steps', function () use ($page, $text, $section) {
    $s = $section($page(), 'flow');

    expect($s)->toContain('<ol')->and(substr_count($s, 'class="ir-v-step"'))->toBe(4)
        ->and($text($s))->toContain('Sample Feed Mill Catalog')->toContain('haulage truck driver');
});

it('explains what the farmer pays and who gets it, with one example from the catalog and no platform fee', function () use ($page, $text, $section, $example) {
    $html = $page();
    $s = $section($html, 'payout');
    $card = $text($example($html));

    expect($text($s))->toContain('On release')->toContain('On reject')->toContain('On cancel')->toContain('InputRun takes no platform fee.')
        ->and($s)->toContain('href="'.url('/about').'#money"');
    foreach (['₦18,200', '₦182,000', '₦5,000', '₦187,000', '₦0', '₦10,000', '₦177,000'] as $amount) {
        expect($card)->toContain($amount);
    }
});

it('shows five things InputRun does, each with a real screen', function () use ($page, $text, $section) {
    $s = $section($page(), 'screens');

    expect(substr_count($s, '<li class="ir-v4-card'))->toBe(5)->and(substr_count($s, '<img'))->toBe(5);
    foreach (['Locks the order before you pay', 'Holds the money where the mill cannot reach it', 'Records the dispatch', 'Puts the count before the code', 'Pays the mill and the driver at once'] as $needle) {
        expect($text($s))->toContain($needle);
    }
});

it('names the six roles from config/roles.php', function () use ($page, $text, $section) {
    $s = $section($page(), 'people');

    expect(substr_count($s, 'class="ir-v4-role"'))->toBe(6)
        ->and($text($s))->toContain(RoleLabel::for('proposer'))->toContain(RoleLabel::for('seller'))->toContain(RoleLabel::for('carrier'))
        ->toContain(RoleLabel::for('origin'))->toContain(RoleLabel::for('resolver'))->toContain('Mills and drivers add a payout account first.');
});

it('fits how Nigerian farms buy feed: the catalog\'s mills by city, labelled, in a card with no prices', function () use ($page, $text, $section) {
    $s = $section($page(), 'local');
    $mills = (new ReflectionClassConstant(App\Catalog\SampleSeeder::class, 'SUPPLIERS'))->getValue();

    expect($text($s))->toContain('Three mills in the Sample Feed Mill Catalog')->and(count($mills))->toBe(3)
        ->and($s)->toContain('data-catalog');
    foreach ($mills as $mill) {
        expect($text($s))->toContain($mill['city'])->toContain($mill['name']);
    }
});

it('keeps every honesty line, the MCP line once, and the five checks', function () use ($page, $text, $section) {
    $html = $page();
    $s = $section($html, 'checks');
    $words = $text($s);

    foreach ([
        'Payments run on a deterministic sandbox processor: no live Paystack and no real money.',
        'The Sample Feed Mill Catalog\'s prices and suppliers are made up.',
        'Holding customers\' money in production needs a CBN-licensed escrow or trustee partner. This project is a ledger and approval-gate package, not a deposit holder.',
        'Disputes are decided by a person.',
        'SMS is simulated: phone check codes, invites and order notices go to your in-app inbox, so the phone check proves nothing about who owns the number.',
        'Codes are four digits, 10,000 values. A real launch would use longer codes or the farmer\'s own payment check.',
    ] as $line) {
        expect($words)->toContain($line);
    }
    expect(substr_count($text($html), 'Your AI can draft. Only you can approve. Only Warden can pay.'))->toBe(1)
        ->and(preg_match_all('/escrow/i', $text($html)))->toBe(1)
        ->and(substr_count($s, 'class="ir-v4-check"'))->toBe(5);
});

it('dares the reader to steal an order: the live counter, the Break It attack names, the judges button', function () use ($page, $text, $section) {
    $html = $page();
    $s = $section($html, 'heist');
    $words = $text($s);

    expect(substr_count($s, '<li'))->toBe(5)->and($s)->toContain('data-heist-total')->and($words)->toContain('Every try is counted here.')
        ->and($words)->not->toContain('₦')
        ->and($s)->toContain('href="'.route('warden-kobo.judge.signup').'"')
        ->and($html)->toContain('<script src="/js/heist-total.js" defer></script>')
        ->and(file_get_contents(public_path('js/heist-total.js')))->toBe(file_get_contents(base_path('../packages/warden-kobo/resources/js/heist-total.js')));
    foreach (['duplicate_webhook', 'double_release', 'price_changed', 'account_swapped', 'hostile_agent', 'guess_code', 'edit_payload', 'fee_at_door'] as $move) {
        expect($words)->toContain(__('wk::heist.moves.'.$move));
    }
});

it('offers every judge a sandbox: the console\'s six tabs, the Time Machine and the fixed dollar rate', function () use ($page, $text, $section) {
    $s = $section($page(), 'sandbox');
    $words = $text($s);
    $tabs = (array) config('warden-kobo.console.roles');

    expect(count($tabs))->toBe(6)->and($words)->toContain('Play all six roles')->and(substr_count($s, '<h3'))->toBe(4)
        ->and($words)->toContain('Show dollars uses a fixed rate of ₦1,400 = $1.')->and($s)->toContain('src="/images/landing/sandbox-console.webp"');
    foreach ($tabs as $tab) {
        expect(strtolower($words))->toContain(strtolower($tab['label']));
    }
});

it('closes with Sign up and the judges button', function () use ($page, $text, $section) {
    $s = $section($page(), 'begin');

    expect($text($s))->toContain('Your next feed order, bought safely')->and($s)->toContain('href="'.route('warden-kobo.member.signup').'"')
        ->and($s)->toContain('href="'.route('warden-kobo.judge.signup').'"');
});

it('keeps the honesty block, the flow, the money and two short questions on About (in-app review 10h)', function () use ($text) {
    $html = (string) test()->get('/about')->assertOk()->getContent();
    $words = $text($html);

    foreach (['within 24 hours', 'Platform fee ₦0', '₦187,000', '₦182,000', '₦177,000', 'all ₦187,000 back', 'Sample Feed Mill Catalog', 'licensed escrow or trustee partner',
        'Disputes are decided by a person', 'no real SMS is sent', 'no live Paystack', 'Your AI can draft. Only you can approve. Only Warden can pay.'] as $needle) {
        expect($words)->toContain($needle);
    }
    foreach (['seller', 'carrier', 'proposer'] as $role) {
        expect($words)->toContain(RoleLabel::inSentence($role));
    }
    expect(substr_count($html, '<details'))->toBe(2)->and(substr_count($html, 'ir-ticket'))->toBeGreaterThan(0)
        ->and(str_word_count(strip_tags(explode('</main>', explode('<main', $html)[1])[0])))->toBeLessThan(380)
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

    expect(substr_count($words, 'Sample Feed Mill Catalog'))->toBeGreaterThanOrEqual(5)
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

it('pins every naira figure on the landing and About to the catalog, the planner and the app config, not to typed numbers', function () use ($page, $text) {
    $words = $text($page()).' '.$text((string) test()->get('/about')->getContent());
    $kano = (new ReflectionClassConstant(App\Catalog\SampleSeeder::class, 'SUPPLIERS'))->getValue()[0];
    $layer = array_values(array_filter($kano['items'], fn (array $i): bool => $i[1] === 'layer feed'))[0];
    $items = 10 * $layer[3];
    $total = $items + $kano['delivery'];
    $fmt = fn (int $k): string => WardenKobo\Money\NairaFormatter::forRole($k);

    expect($kano['name'])->toBe('Kano Feed Mill')
        ->and($total)->toBe(config('escrow.sample.item_minor') + config('escrow.sample.carrier_fee_minor'))
        ->and($words)->toContain($fmt($items))->toContain($fmt($total))->toContain($fmt($kano['delivery']))
        ->and($words)->not->toContain('Zaria')->not->toContain('mills deliver to');

    $limit = (int) config('inputrun.default_limit_minor');
    $known = array_map($fmt, [0, $items, $total, $kano['delivery'], 2 * $kano['delivery'], $items - $kano['delivery'], $layer[3], $limit, $limit - $total, 140_000]);
    preg_match_all('/₦\d{1,3}(?:,\d{3})*(?:\.\d+)?/u', $words, $m);
    expect(array_values(array_diff(array_unique($m[0]), $known)))->toBe([]);
});

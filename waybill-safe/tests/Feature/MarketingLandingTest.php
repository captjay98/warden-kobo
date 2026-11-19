<?php

declare(strict_types=1);

use App\Support\RoleLabel;
use WardenKobo\Testing\ThirdPartyFonts;
use WardenKobo\Ui\IconLint;

// M0 (docs/ui/screens.md, R19.1): the marketing landing page at `/`, a full product page. Copy, sections and links; the look is
// checked in e2e/marketing-waybill-safe.spec.ts. Every number on the page must be true of this app (item ₦150,000 + driver ₦5,000).

$page = fn (): string => (string) test()->get('/')->assertOk()->getContent();
$text = fn (string $html): string => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5)) ?? '');
$section = function (string $html, string $id): string {
    $start = strpos($html, 'id="'.$id.'"');
    expect($start)->not->toBeFalse();
    $rest = substr($html, (int) $start);
    $end = strpos($rest, '</section>');

    return $end === false ? $rest : substr($rest, 0, $end);
};

it('says in one sentence what it does and who it protects, with Sign up, Sign in and the quiet judges link', function () use ($page) {
    $html = $page();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('Pay only when the parcel is in your hands')
        ->and($html)->toContain('holds the buyer&#039;s money until the carton is opened at the destination motor park')
        ->and($html)->toContain('href="'.route('warden-kobo.member.signup').'"')
        ->and($html)->toContain('href="'.route('warden-kobo.member.signin').'"')
        ->and($html)->toContain('Judges: try the sandbox')
        ->and($html)->toContain('href="'.route('warden-kobo.judge.signup').'"')
        ->and($html)->toContain('No real money moves');
});

it('has Sign up as the one primary action and Sign in as the secondary one in the hero', function () use ($page) {
    $html = $page();

    expect($html)->toMatch('/<a class="wb-button" data-warm href="[^"]*sign-up[^"]*">\s*Sign up\s*<\/a>/')
        ->and($html)->toMatch('/<a class="wb-button wb-button--secondary" href="[^"]*sign-in[^"]*">\s*Sign in\s*<\/a>/');
});

it('has every section, in the order of the page, each with its own heading', function () use ($page) {
    $html = $page();
    $ids = ['landing-title', 'rule', 'how', 'problem', 'roles', 'fees', 'risks', 'honesty', 'faq', 'start'];
    $at = array_map(fn (string $id): int|false => strpos($html, 'id="'.$id.'"'), $ids);

    expect(in_array(false, $at, true))->toBeFalse()
        ->and($at)->toBe(collect($at)->sort()->values()->all());
    foreach (['problem', 'rule', 'how', 'roles', 'risks', 'fees', 'honesty', 'faq'] as $id) {
        expect($html)->toContain('aria-labelledby="'.$id.'-title"')->and($html)->toContain('id="'.$id.'-title"');
    }
});

it('shows the product in the hero: the buyer\'s waybill and the driver\'s keypad as HTML, not images', function () use ($page, $text) {
    $html = $page();
    $hero = substr($html, 0, (int) strpos($html, 'id="rule"'));

    expect($hero)->toContain('wb-phone--buyer')->and($hero)->toContain('wb-phone--driver')
        ->and($hero)->toContain('wb-ticket wb-m-ticket')->and($hero)->toContain('wb-m-keypad')
        ->and($text($hero))->toContain('Pay ₦155,000 into hold')->and($text($hero))->toContain('You are paid ₦5,000 whichever code they give')
        ->and($html)->not->toContain('<img');
});

it('states the problem as the questions a buyer asks, without invented quotes or testimonials', function () use ($page, $text, $section) {
    $words = $text($section($page(), 'problem'));

    expect($words)->toContain('Paying a stranger in a chat is a leap of faith')
        ->and($words)->toContain('If I pay first, will the parcel ever come?')
        ->and($words)->toContain('all ₦155,000 goes back to the buyer')
        ->and($words)->toContain('What if the box is empty or wrong?')
        ->and(strtolower($words))->not->toContain('testimonial');
});

it('leads with the park rule: the driver is paid either way and a rejected parcel goes back before any refund', function () use ($page, $text, $section) {
    $html = $page();
    $words = $text($section($html, 'rule'));

    expect(strpos($html, 'id="rule"'))->toBeLessThan(strpos($html, 'id="how"'))
        ->and($words)->toContain('The driver is paid either way')
        ->and($words)->toContain('paid whichever code')
        ->and($words)->toContain('wants the buyer to open the carton')
        ->and($words)->toContain('A rejected parcel goes back before any refund')
        ->and($words)->toContain('only after the origin motor park logs it as returned')
        ->and($words)->toContain('₦145,000')
        ->and($words)->toContain('nobody ends up with both the parcel and the money');
});

it('draws how a deal works in four steps with the ticket link, hold, code slips and the payout', function () use ($page, $text, $section) {
    $html = $page();
    $how = $section($html, 'how');
    $words = $text($how);

    foreach (['Share the deal link', 'Pay into hold', 'Open the carton, then give a code', 'Everyone is paid from the hold'] as $title) {
        expect($words)->toContain($title);
    }
    expect(substr_count($how, 'class="wb-m-step"'))->toBe(4)
        ->and($how)->toContain('wb-m-slip--release')->toContain('wb-m-slip--reject')
        ->and($words)->toContain('₦155,000')->and($words)->toContain('₦147,750')->and($words)->toContain('₦2,250')
        ->and($words)->toContain('48 hours')->and($words)->toContain('24 hours');
});

it('shows what each person sees, with the role labels from config/roles.php', function () use ($page, $text, $section) {
    $words = $text($section($page(), 'roles'));

    foreach (['seller', 'buyer', 'carrier', 'origin', 'destination', 'resolver'] as $role) {
        expect($words)->toContain(RoleLabel::for($role));
    }
    expect($words)->toContain('₦147,750')->and($words)->toContain('Pay ₦155,000 into hold')->and($words)->toContain('₦0.00 left to allocate');
});

it('lists what can go wrong as a table of attempt and result, including the Break It scenarios', function () use ($page, $text, $section) {
    $risks = $section($page(), 'risks');
    $words = $text($risks);

    expect($risks)->toContain('<table')->toContain('<caption')->toContain('scope="col"')->toContain('scope="row"')
        ->and(substr_count($risks, '<tr>'))->toBe(11);
    foreach ([
        'The same payment notification arrives twice', 'Two release requests arrive at the same moment', 'The price is changed after the buyer approved it',
        'payout account is swapped after approval', 'A hostile AI agent', 'Five wrong codes lock entry for 15 minutes', 'The payment stops',
    ] as $needle) {
        expect($words)->toContain($needle);
    }
});

it('puts fees in plain numbers that add up to the buyer\'s ₦155,000', function () use ($page, $text, $section) {
    $words = $text($section($page(), 'fees'));

    expect($words)->toContain('₦155,000')->toContain('₦147,750')->toContain('₦2,250')->toContain('₦145,000')->toContain('₦10,000')
        ->and($words)->toContain('1.5% of the item price')
        ->and(147_750 + 5_000 + 2_250)->toBe(155_000)
        ->and(145_000 + 10_000)->toBe(155_000);
});

it('is honest: sandbox, no live Paystack, a licensed escrow partner in production, disputes by a person, with a link to About', function () use ($page, $text, $section) {
    $honesty = $section($page(), 'honesty');
    $words = $text($honesty);

    expect($words)->toContain('No live Paystack')->toContain('licensed escrow or trustee partner')->toContain('not a deposit holder')
        ->and($words)->toContain('Disputes are decided by a person')->toContain('no real SMS is sent')
        ->and($honesty)->toContain('href="'.url('/about').'"');
});

it('has an FAQ of eight questions that open and close without script', function () use ($page, $section) {
    $faq = $section($page(), 'faq');

    expect(substr_count($faq, '<details'))->toBe(8)->and(substr_count($faq, '<summary'))->toBe(8)->and($faq)->not->toContain('<script');
});

it('closes with Sign up, Sign in and the judges link', function () use ($page, $section) {
    $cta = $section($page(), 'start');

    expect($cta)->toContain('href="'.route('warden-kobo.member.signup').'"')->toContain('href="'.route('warden-kobo.member.signin').'"')
        ->toContain('href="'.route('warden-kobo.judge.signup').'"')->toContain('Judges: try the sandbox');
});

it('names roles from config/roles.php and never names a chat app', function () use ($page, $text) {
    $words = $text($page());

    expect($words)->toContain('chat vendor')
        ->and($words)->toContain('motor park driver')
        ->and(strtolower($words))->not->toContain('whatsapp')
        ->and(RoleLabel::inSentence('seller'))->toBe('chat vendor')
        ->and(RoleLabel::inSentence('carrier'))->toBe('motor park driver');
});

it('has a full footer with product links, the demo links and an unlinked Built on Warden + Kobo note that names no other app', function () use ($page, $text) {
    $html = $page();
    $foot = substr($html, (int) strpos($html, 'class="wb-m-sitefoot"'));
    $built = substr($html, (int) strpos($html, 'id="built"'));
    $built = substr($built, 0, (int) strpos($built, '</div>'));

    expect($text($foot))->toContain('Product')->toContain('About this demo')->toContain('Built on Warden + Kobo')
        ->and($text($built))->toContain('open-source package')
        ->and($built)->not->toContain('<a ')
        ->and($html)->not->toMatch('/InputRun/i')
        ->and(substr_count($html, 'wk-sandbox-footer'))->toBe(1)->and($html)->toContain('href="'.url('/about').'"');
});

it('invents nothing: no statistics, testimonials, customer logos, partner or bank names and no press quotes', function () use ($page, $text) {
    $words = strtolower($text($page()));

    foreach (['testimonial', 'trusted by', 'as seen', 'featured in', 'press release', 'zenith', 'gtbank', 'access bank', 'first bank', 'uba', 'opay', 'flutterwave', 'monnify', 'moniepoint', 'kuda'] as $banned) {
        expect(preg_match('/\b'.preg_quote($banned, '/').'\b/', $words))->toBe(0, $banned);
    }
    expect($words)->not->toMatch('/\d+\s?% of (users|buyers|sellers|deals)/');
});

it('makes no third-party request: no external src, link, script, font or image, and no emoji', function () use ($page) {
    $html = $page();
    preg_match_all('/(?:src|href|action)="(https?:)?\/\/([^"\/]+)/', $html, $m);
    $own = [parse_url(url('/'), PHP_URL_HOST)];
    $hosts = array_values(array_unique(array_filter($m[2], fn (string $h): bool => ! in_array($h, $own, true))));

    expect($hosts)->toBe([])
        ->and(ThirdPartyFonts::violations($html))->toBe([])
        ->and($html)->not->toContain('<img')->and($html)->not->toMatch('/<script\b(?![^>]*\bsrc="\/js\/)/')
        ->and(preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $html))->toBe(0);
});

it('draws status with a word and an icon, not colour alone, and keeps every icon in the sprite', function () use ($page) {
    $html = $page();
    $sprite = (string) file_get_contents(resource_path('views/partials/icons.blade.php'));

    expect(IconLint::missing([resource_path('views')], $sprite))->toBe([])
        ->and($html)->toContain('wk-chip')
        ->and($html)->toContain('wb-stamp');
});

it('stops its entrance motion for people who ask for less', function () {
    $css = (string) file_get_contents(resource_path('css/app.css'));

    expect($css)->toContain('@media (prefers-reduced-motion: reduce)')
        ->and($css)->toMatch('/prefers-reduced-motion: reduce\)\s*\{[^}]*wb-m-enter[^}]*animation: none/s');
});

it('shows no raw translation key', function () use ($page) {
    expect($page())->not->toMatch('/landing\.[a-z_.]+/');
});

it('has a skip link and a labelled main landmark', function () use ($page) {
    $html = $page();

    expect($html)->toContain('href="#main"')->and($html)->toContain('<main id="main"')->and($html)->toContain('<html lang="en">')
        ->and($html)->toContain('name="description"');
});

it('pins every naira figure on the page to the planner and the app config, so no number is invented', function () use ($page) {
    $sample = config('escrow.sample');
    $payload = \WardenKobo\Warden\Warden::previewPayload(['parties' => ['approver' => 'b', 'seller' => 's', 'carrier' => 'c'], 'item' => ['description' => 'x', 'amount_minor' => $sample['item_minor']], 'carrier_fee_minor' => $sample['carrier_fee_minor'], 'fee_bps' => config('escrow.fee_bps'), 'payout_accounts' => []]);
    $allowed = [0, $payload['total_minor'], $sample['item_minor'], $sample['carrier_fee_minor']];
    foreach (['release', 'reject_returned', 'not_returned', 'cancel'] as $outcome) {
        $plan = \WardenKobo\Escrow\PayoutPlanner::projectDraft($payload, $outcome);
        $allowed[] = $plan->refundMinor;
        foreach ($plan->captures as $leg) {
            $allowed[] = $leg['amount_minor'];
        }
    }
    $reject = \WardenKobo\Escrow\PayoutPlanner::projectDraft($payload, 'reject_returned');
    $allowed[] = array_sum(array_column($reject->captures, 'amount_minor'));
    $known = array_map(fn (int $k): string => \WardenKobo\Money\NairaFormatter::forRole($k), array_unique($allowed));
    preg_match_all('/₦\d{1,3}(?:,\d{3})*(?:\.\d+)?/u', html_entity_decode(strip_tags($page())), $m);

    $known[] = '₦0.00'; // the resolver mock's "left to allocate" line

    expect(config('escrow.fee_bps'))->toBe(150)
        ->and(array_values(array_diff(array_unique($m[0]), $known)))->toBe([]);
});

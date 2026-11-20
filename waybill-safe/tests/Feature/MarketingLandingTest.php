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

it('says in one sentence what it does and who it protects, with Sign up and the judges button', function () use ($page) {
    $html = $page();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('Pay only when the parcel is in your hands')
        ->and($html)->toContain('holds the buyer&#039;s ₦155,000 until the carton is opened at the destination motor park')
        ->and($html)->toContain('href="'.route('warden-kobo.member.signup').'"')
        ->and($html)->toContain('href="'.route('warden-kobo.member.signin').'"')
        ->and($html)->toContain('Judges: try the sandbox')
        ->and($html)->toContain('href="'.route('warden-kobo.judge.signup').'"')
        ->and($html)->toContain('no real money moves');
});

it('has Sign up as the one primary action and the judges button as the other in the hero', function () use ($page) {
    $html = $page();
    $hero = substr($html, 0, (int) strpos($html, 'id="problem"'));

    expect($hero)->toMatch('/<a class="wb-button" data-warm href="[^"]*sign-up[^"]*">\s*Sign up\s*<\/a>/')
        ->and($hero)->toMatch('/<a class="wb-button wb-button--secondary" data-warm href="[^"]*">\s*Judges: try the sandbox\s*<\/a>/')
        ->and(substr_count($hero, 'class="wb-button'))->toBe(3); // Sign up, Judges, and the phone's drawn Pay button
});

it('has five sections, in the order of the page, each with its own heading', function () use ($page) {
    $html = $page();
    $ids = ['landing-title', 'problem', 'how', 'rob', 'start'];
    $at = array_map(fn (string $id): int|false => strpos($html, 'id="'.$id.'"'), $ids);

    expect(in_array(false, $at, true))->toBeFalse()
        ->and($at)->toBe(collect($at)->sort()->values()->all())
        ->and(substr_count($html, '<section'))->toBe(5);
    foreach (['problem', 'how', 'rob'] as $id) {
        expect($html)->toContain('aria-labelledby="'.$id.'-title"')->and($html)->toContain('id="'.$id.'-title"');
    }
});

it('shows the product in the hero: one phone with the buyer\'s waybill in hold, as HTML, not an image', function () use ($page, $text) {
    $html = $page();
    $hero = substr($html, 0, (int) strpos($html, 'id="problem"'));

    expect(substr_count($hero, 'class="wb-phone"'))->toBe(1)
        ->and($hero)->toContain('wb-ticket wb-m-ticket')
        ->and($text($hero))->toContain('Pay ₦155,000 into hold')->and($text($hero))->toContain('In hold')
        ->and($html)->not->toContain('<img');
});

it('states the problem as three short cards, without invented quotes or testimonials', function () use ($page, $text, $section) {
    $problem = $section($page(), 'problem');
    $words = $text($problem);

    expect(substr_count($problem, 'class="wb-m-card"'))->toBe(3)
        ->and($words)->toContain('Pay before it ships')->and($words)->toContain('Open a wrong box')->and($words)->toContain('Send a parcel back')
        ->and(strtolower($words))->not->toContain('testimonial');
});

it('draws how a deal works in four steps and the release split', function () use ($page, $text, $section) {
    $how = $section($page(), 'how');
    $words = $text($how);

    foreach (['Share the deal link', 'Pay into hold', 'Open the carton, give a code', 'Get paid from the hold'] as $title) {
        expect($words)->toContain($title);
    }
    expect(substr_count($how, 'class="wb-m-step"'))->toBe(4)
        ->and($words)->toContain('₦155,000')->and($words)->toContain('₦147,750')->and($words)->toContain('₦2,250')->and($words)->toContain('24 hours');
});

it('invites a heist: the five attacks in short, an optional live total with a static fallback, and the sandbox button', function () use ($page, $text, $section) {
    $html = $page();
    $rob = $section($html, 'rob');

    expect(substr_count($rob, '<li>'))->toBe(5)
        ->and($text($rob))->toContain('Replay a payment')->toContain('Swap the payout account')->toContain('Send a hostile AI agent')
        ->and($rob)->toContain('data-heist-total')->and($text($rob))->toContain('Every try is counted here.')
        ->and($rob)->toContain('href="'.route('warden-kobo.judge.signup').'"')
        ->and($html)->toContain('<script src="/js/heist-total.js" defer></script>')
        ->and(public_path('js/heist-total.js'))->toBeFile()
        ->and(file_get_contents(public_path('js/heist-total.js')))->toBe(file_get_contents(base_path('../packages/warden-kobo/resources/js/heist-total.js')));
});

it('keeps the honesty line on the landing and links to the full details on About', function () use ($page, $text, $section) {
    $start = $section($page(), 'start');
    $words = $text($start);

    expect($words)->toContain('no live Paystack')->toContain('licensed escrow or trustee partner')->toContain('not a deposit holder')
        ->and($words)->toContain('Disputes are decided by a person')->toContain('No real SMS is sent')
        ->and($start)->toContain('href="'.url('/about').'"')->and($words)->toContain('Full details')
        ->and($start)->toContain('href="'.route('warden-kobo.member.signup').'"');
});

it('keeps the full details on About: numbers, roles, attacks, limits and the eight questions', function () use ($text) {
    $html = (string) test()->get('/about')->assertOk()->getContent();
    $words = $text($html);

    foreach (['₦155,000', '₦147,750', '₦2,250', '₦145,000', '₦10,000', '1.5% of the item price', 'Five wrong codes lock entry for 15 minutes', 'The same payment notification arrives twice', 'A hostile AI agent', 'The payment stops', 'No live Paystack', 'licensed escrow or trustee partner', 'Disputes are decided by a person', 'no real SMS is sent'] as $needle) {
        expect($words)->toContain($needle);
    }
    foreach (['seller', 'buyer', 'carrier', 'origin', 'destination', 'resolver'] as $role) {
        expect($words)->toContain(RoleLabel::for($role));
    }
    expect(substr_count($html, '<details'))->toBe(8)->and(substr_count($html, '<summary'))->toBe(8)
        ->and($html)->toContain('<table')->toContain('scope="col"')->toContain('scope="row"')
        ->and(147_750 + 5_000 + 2_250)->toBe(155_000)->and(145_000 + 10_000)->toBe(155_000);
});

it('names roles from config/roles.php and never names a chat app', function () use ($page, $text) {
    $words = $text($page());

    expect($words)->toContain('chat vendor')
        ->and($words)->toContain('motor park driver')
        ->and(strtolower($words))->not->toContain('whatsapp')
        ->and(RoleLabel::inSentence('seller'))->toBe('chat vendor')
        ->and(RoleLabel::inSentence('carrier'))->toBe('motor park driver');
});

it('has a short footer with the demo links and an unlinked built-on line that names no other app', function () use ($page, $text) {
    $html = $page();
    $foot = substr($html, (int) strpos($html, 'wb-m-sitefoot"'));

    expect($text($foot))->toContain('About this demo')->toContain('Built on the open-source Warden + Kobo package')
        ->and(preg_match('/<p>Built on[^<]*<\/p>/', $foot))->toBe(1)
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

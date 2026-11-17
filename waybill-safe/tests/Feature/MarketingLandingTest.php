<?php

declare(strict_types=1);

use App\Support\RoleLabel;
use WardenKobo\Testing\ThirdPartyFonts;
use WardenKobo\Ui\IconLint;

// M0 (docs/ui/screens.md, R19.1): the marketing landing page at `/`. Copy and links; the look is checked in e2e/marketing-waybill-safe.spec.ts.

beforeEach(fn () => config()->set('app.other_app_url', 'https://inputrun.example/'));

$page = fn (): string => (string) test()->get('/')->assertOk()->getContent();
$text = fn (string $html): string => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5)) ?? '');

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

it('has Sign up as the one primary action and Sign in as the secondary one', function () use ($page) {
    $html = $page();

    expect($html)->toMatch('/<a class="wb-button" href="[^"]*sign-up[^"]*">\s*Sign up\s*<\/a>/')
        ->and($html)->toMatch('/<a class="wb-button wb-button--secondary" href="[^"]*sign-in[^"]*">\s*Sign in\s*<\/a>/');
});

it('puts the two new things before the three steps, each in plain words with the reference amounts', function () use ($page, $text) {
    $html = $page();
    $words = $text($html);

    expect(strpos($html, 'id="new"'))->toBeLessThan(strpos($html, 'id="how"'))
        ->and($words)->toContain('The driver is paid either way')
        ->and($words)->toContain('paid whichever code')
        ->and($words)->toContain('wants you to open the carton')
        ->and($words)->toContain('A rejected parcel goes back before any refund')
        ->and($words)->toContain('only after the origin park logs it as returned')
        ->and($words)->toContain('₦145,000')
        ->and($words)->toContain('nobody ends up with both the parcel and the money');
});

it('draws how a deal works in three steps with the waybill ticket, the code slips and the driver keypad', function () use ($page, $text) {
    $html = $page();
    $words = $text($html);

    foreach (['Share the deal link', 'Pay into hold', 'Open the carton, then give a code'] as $title) {
        expect($words)->toContain($title);
    }
    expect(substr_count($html, 'class="wb-ticket wb-m-ticket'))->toBe(1)
        ->and($html)->toContain('wb-m-slip--release')->toContain('wb-m-slip--reject')
        ->and($html)->toContain('wb-m-keypad')
        ->and($words)->toContain('₦155,000')->and($words)->toContain('₦147,750')->and($words)->toContain('₦5,000');
});

it('names roles from config/roles.php and never names a chat app', function () use ($page, $text) {
    $words = $text($page());

    expect($words)->toContain('chat vendor')
        ->and($words)->toContain('motor park driver')
        ->and(strtolower($words))->not->toContain('whatsapp')
        ->and(RoleLabel::inSentence('seller'))->toBe('chat vendor')
        ->and(RoleLabel::inSentence('carrier'))->toBe('motor park driver');
});

it('has the Built on Warden + Kobo band linking to the other app, and the other app only there and in the top bar', function () use ($page, $text) {
    $html = $page();

    expect($text($html))->toContain('Built on Warden + Kobo')->and($text($html))->toContain('one skeleton')
        ->and($html)->toContain('id="built"')
        ->and(substr_count($html, 'href="https://inputrun.example/"'))->toBe(2);
});

it('keeps one footer line with About this demo', function () use ($page) {
    $html = $page();

    expect(substr_count($html, 'wk-sandbox-footer'))->toBe(1)->and($html)->toContain('About this demo')->and($html)->toContain('href="'.url('/about').'"');
});

it('makes no third-party request: no external src, link, script, font or image, and no emoji', function () use ($page) {
    $html = $page();
    preg_match_all('/(?:src|href|action)="(https?:)?\/\/([^"\/]+)/', $html, $m);
    $own = [parse_url(url('/'), PHP_URL_HOST), 'inputrun.example'];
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
        ->and($html)->toContain('wk-chip')
        ->and($html)->toContain('wb-stamp');
});

it('shows no raw translation key', function () use ($page) {
    expect($page())->not->toMatch('/landing\.[a-z_.]+/');
});

it('has a skip link and a labelled main landmark', function () use ($page) {
    $html = $page();

    expect($html)->toContain('href="#main"')->and($html)->toContain('<main id="main"')->and($html)->toContain('<html lang="en">')
        ->and($html)->toContain('name="description"');
});

<?php

declare(strict_types=1);

use App\Support\RoleLabel;
use WardenKobo\Testing\ThirdPartyFonts;
use WardenKobo\Ui\IconLint;

// M0 (docs/ui/screens.md, R19.1): the marketing landing page at `/`. Copy and links; the look, light and dark, is checked in e2e/marketing-input-run.spec.ts.

beforeEach(fn () => config()->set('app.other_app_url', 'https://waybillsafe.example/'));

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

    expect($html)->toMatch('/<a class="ir-button" href="[^"]*sign-up[^"]*">\s*Sign up\s*<\/a>/')
        ->and($html)->toMatch('/<a class="ir-button ir-button--secondary" href="[^"]*sign-in[^"]*">\s*Sign in\s*<\/a>/');
});

it('puts the two new things before the three steps: an AI that drafts but cannot pay, and the three guards that enforce it', function () use ($page, $text) {
    $html = $page();
    $words = $text($html);

    expect(strpos($html, 'id="new"'))->toBeLessThan(strpos($html, 'id="how"'))
        ->and($words)->toContain('The AI drafts. It cannot pay.')
        ->and($words)->toContain('checked again at the moment money moves')
        ->and($words)->toContain('If the price, the mill or the account changed, nothing is paid')
        ->and($words)->toContain('The limit is enforced, not promised')
        ->and($words)->toContain('write-time hook')
        ->and($words)->toContain('architecture test')
        ->and($words)->toContain('tool registry')
        ->and($words)->toContain('Your AI can draft. Only you can approve. Only Warden can pay.');
});

it('draws how an order works in three steps with the chat, the exact-order card with its fingerprint and the farm-gate count', function () use ($page, $text) {
    $html = $page();
    $words = $text($html);

    foreach (['Ask the agent', 'Approve the exact order', 'Count the bags, then give a code'] as $title) {
        expect($words)->toContain($title);
    }
    expect($html)->toContain('ir-m-bubble')->and($html)->toContain('ir-m-order')->and($html)->toContain('ir-m-count')
        ->and($words)->toContain('Deal fingerprint')
        ->and($words)->toContain('₦187,000')->and($words)->toContain('₦177,000');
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

it('has the Built on Warden + Kobo band linking to the other app, and the other app only there and in the top bar', function () use ($page, $text) {
    $html = $page();

    expect($text($html))->toContain('Built on Warden + Kobo')->and($text($html))->toContain('one skeleton')
        ->and($html)->toContain('id="built"')
        ->and(substr_count($html, 'href="https://waybillsafe.example/"'))->toBe(2);
});

it('keeps one footer line with About this demo and the theme toggle', function () use ($page) {
    $html = $page();

    expect(substr_count($html, 'wk-sandbox-footer'))->toBe(1)->and($html)->toContain('About this demo')->and($html)->toContain('data-ir-theme-toggle')
        ->and($html)->toContain('/js/ir-theme.js');
});

it('makes no third-party request: no external src, link, script, font or image, and no emoji', function () use ($page) {
    $html = $page();
    preg_match_all('/(?:src|href|action)="(https?:)?\/\/([^"\/]+)/', $html, $m);
    $own = [parse_url(url('/'), PHP_URL_HOST), 'waybillsafe.example'];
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
        ->and($html)->toContain('wk-chip')->and($html)->toContain('ir-m-can')->and($html)->toContain('ir-m-cannot');
});

it('shows no raw translation key', function () use ($page) {
    expect($page())->not->toMatch('/landing\.[a-z_.]+/');
});

it('has a skip link, a main landmark and a description', function () use ($page) {
    $html = $page();

    expect($html)->toContain('href="#main"')->and($html)->toContain('<main id="main"')->and($html)->toContain('<html lang="en">')
        ->and($html)->toContain('name="description"');
});

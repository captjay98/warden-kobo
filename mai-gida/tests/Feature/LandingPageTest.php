<?php

declare(strict_types=1);

// The marketing landing (ported from the approved "taste" mock, refined to the app's Tubali look).
// One static page: no session, no database, no third-party fonts, honest about the sandbox.

test('the landing carries the five sections of the approved mock', function (): void {
    $html = $this->get('/')->assertOk()->getContent();

    foreach (['roles', 'rules', 'heist', 'settle', 'sandbox'] as $section) {
        expect($html)->toContain('data-section="'.$section.'"');
    }

    expect($html)->toContain('Four roles, one rent hold')
        ->and($html)->toContain('Rule packs and fee caps')
        ->and($html)->toContain('Rob this deal if you can')
        ->and($html)->toContain('How every rent hold settles')
        ->and($html)->toContain('Start a letting in the judge sandbox')
        ->and($html)->toContain('data-heist-total');
});

test('the landing loads nothing from a third party and uses only the app fonts', function (): void {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('fonts.googleapis.com')
        ->and($html)->not->toContain('fonts.gstatic.com')
        ->and($html)->not->toMatch('~(?:src|href)="https?://(?!127\.0\.0\.1|localhost)~');

    foreach (['/css/theme.css', '/css/app.css'] as $sheet) {
        $css = (string) file_get_contents(public_path($sheet));
        expect($css)->not->toMatch('~url\(\s*[\'"]?https?:~')
            ->and($css)->not->toContain('@import');
    }

    $theme = (string) file_get_contents(public_path('/css/app.css'));
    preg_match_all("~url\('(/fonts/[^']+)'\)~", $theme, $m);
    expect($m[1])->not->toBeEmpty();
    foreach ($m[1] as $font) {
        expect(file_exists(public_path($font)))->toBeTrue($font.' is missing');
    }
});

test('the landing says what release and reject really pay, and stays honest about the sandbox', function (): void {
    $html = $this->get('/')->assertOk()->getContent();

    // Release: landlord rent plus agent fee. Reject: all back to the tenant, agent nothing.
    expect($html)->toContain('Landlord ₦1,200,000')
        ->and($html)->toContain('Agent ₦120,000')
        ->and($html)->toContain('Agent ₦0')
        ->and($html)->not->toContain('Landlord paid ₦1,320,000');

    // Honesty rules: sandbox processor, not a deposit holder, simulated SMS, a person decides disputes.
    expect($html)->toContain('CBN-licensed')
        ->and($html)->toContain('no real money')
        ->and(strtolower($html))->toContain('simulated')
        ->and(strtolower($html))->toContain('a person decides');

    // Every phone frame shows a real screenshot that exists.
    preg_match_all('~/img/(landing-[a-z-]+\.png)~', $html, $m);
    expect(array_unique($m[1]))->not->toBeEmpty();
    foreach (array_unique($m[1]) as $img) {
        expect(file_exists(public_path('img/'.$img)))->toBeTrue($img);
    }
});

<?php

declare(strict_types=1);

// The marketing landing: a faithful port of the approved "taste" mock (Antigravity scratch
// maigida-taste/index.html). Same section order, same nav and dropdown, same workbench, keypad,
// pinned chapters, rule-pack switcher, heist panel and closing band, with the mock's own assets
// served from public/landing/. One static page: no session, no database, no third-party fonts.

test('the landing keeps the mock sections in the mock order', function (): void {
    $html = $this->get('/')->assertOk()->getContent();

    $marks = [
        'class="nav"',
        'class="hero hero--split"',
        'id="workbench"',
        'id="rules"',
        'id="heist"',
        'data-moment="pinned-chapters"',
        'class="footer closing footer--dark"',
    ];
    $last = -1;
    foreach ($marks as $mark) {
        $at = strpos($html, $mark);
        expect($at)->not->toBeFalse($mark.' is missing');
        expect($at)->toBeGreaterThan($last, $mark.' is out of order');
        $last = $at;
    }

    expect($html)->toContain('Yearly rent escrow for Nigeria')
        ->and($html)->toContain('Four roles, one rent hold')
        ->and($html)->toContain('Rule packs and fee caps')
        ->and($html)->toContain('Rent heist and security checks')
        ->and($html)->toContain('How every rent hold settles')
        ->and($html)->toContain('Start a letting in the judge sandbox');
});

test('the landing carries the mock interactive pieces and the cream nav dropdown', function (): void {
    $html = $this->get('/')->assertOk()->getContent();

    // The mock's root switches: sharp corners, block buttons, motion on.
    expect($html)->toContain('data-radius="sharp"')
        ->and($html)->toContain('data-buttons="block"');

    // Nav dropdown menu and the phone toggle.
    expect($html)->toContain('class="nav__menu"')
        ->and($html)->toContain('class="nav__toggle"');

    // The four role tabs of the workbench, the keypad, the three rule packs and the four attacks.
    foreach (['draft', 'landlord', 'tenant', 'keypad'] as $role) {
        expect($html)->toContain('data-role="'.$role.'"');
    }
    expect($html)->toContain('id="role-stage"');
    foreach (['kaduna', 'abuja', 'lagos'] as $state) {
        expect($html)->toContain('data-state="'.$state.'"');
    }
    foreach (['swap', 'door', 'hash', 'double'] as $atk) {
        expect($html)->toContain('data-atk="'.$atk.'"');
    }
    expect(substr_count($html, 'class="mo-pc__step"'))->toBe(3);
});

test('the landing links the mock assets and every one of them is served from this app', function (): void {
    $html = $this->get('/')->assertOk()->getContent();

    preg_match_all('~(?:href|src)="(/landing/[^"]+)"~', $html, $m);
    $assets = array_unique($m[1]);
    foreach ([
        '/landing/assets/system.css', '/landing/assets/layout/layout.css', '/landing/assets/motion/motion.css',
        '/landing/assets/moments/pinned-chapters/moment.css', '/landing/assets/system.js',
        '/landing/assets/moments/moments.js', '/landing/landing.css', '/landing/landing.js',
    ] as $needed) {
        expect($assets)->toContain($needed);
    }
    foreach ($assets as $asset) {
        expect(file_exists(public_path(ltrim($asset, '/'))))->toBeTrue($asset.' is missing');
    }
});

test('the landing loads nothing from a third party and self-hosts Besley and Albert Sans', function (): void {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('fonts.googleapis.com')
        ->and($html)->not->toContain('fonts.gstatic.com')
        ->and($html)->not->toMatch('~(?:src|href)="https?://(?!127\.0\.0\.1|localhost)~');

    $css = (string) file_get_contents(public_path('landing/landing.css'));
    expect($css)->not->toMatch('~url\(\s*[\'"]?https?:~')
        ->and($css)->not->toContain('@import')
        ->and($css)->toContain('font-family: "Besley"')
        ->and($css)->toContain('font-family: "Albert Sans"');

    preg_match_all("~url\\('(/fonts/[^']+)'\\)~", $css, $f);
    expect($f[1])->not->toBeEmpty();
    foreach ($f[1] as $font) {
        expect(file_exists(public_path($font)))->toBeTrue($font.' is missing');
    }
});

test('the landing says what release and reject really pay, and stays honest about the sandbox', function (): void {
    $html = $this->get('/')->assertOk()->getContent();

    // Release: landlord rent plus agent fee. Reject: all back to the tenant, agent nothing.
    expect($html)->toContain('Landlord ₦1,200,000 + Agent ₦120,000')
        ->and($html)->toContain('Tenant ₦1,320,000 · Agent ₦0')
        ->and($html)->not->toContain('Landlord paid ₦1,320,000');

    // Honesty rules: sandbox processor, not a deposit holder, simulated SMS, a person decides disputes.
    expect($html)->toContain('CBN-licensed')
        ->and($html)->toContain('no real money')
        ->and(strtolower($html))->toContain('simulated')
        ->and(strtolower($html))->toContain('a person decides');

    // The live counter keeps working.
    expect($html)->toContain('data-heist-total')
        ->and($html)->toContain('/js/heist-total.js');
});

test('the landing says Lagos bans both caution deposits and inspection fees, as the Lagos rule pack does', function (): void {
    $html = $this->get('/')->assertOk()->getContent();
    $js = (string) file_get_contents(public_path('landing/landing.js'));

    expect($html)->toContain('caution and inspection fees banned')
        ->and($js)->toContain('caution deposits and inspection fees are banned')
        ->and($js)->not->toContain('not a caution deposit');
});

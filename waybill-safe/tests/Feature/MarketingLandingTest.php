<?php

declare(strict_types=1);

use App\Support\RoleLabel;
use WardenKobo\Escrow\PayoutPlanner;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Testing\ThirdPartyFonts;
use WardenKobo\Ui\IconLint;
use WardenKobo\Warden\Warden;

// M0 landing v3 (docs/ui/screens.md, docs/ui/landing-v3/waybill-safe-copy.md, R19.1): a full product page with real screenshots.
// Copy, sections, images and links; the look is checked in e2e/marketing-waybill-safe.spec.ts. Every number on the page must be true
// of this app (item ₦150,000 + driver ₦5,000; release ₦147,750 + ₦5,000 + ₦2,250; reject ₦145,000 + ₦10,000).

// Livewire keeps "a component rendered" in a static; a real request to the landing starts clean, so each test does too (EdgeLandingTest).
beforeEach(fn () => \Livewire\Livewire::flushState());

$page = fn (): string => (string) test()->get('/')->assertOk()->getContent();
$text = fn (string $html): string => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(preg_replace('/<script\b.*?<\/script>/is', ' ', $html) ?? ''), ENT_QUOTES | ENT_HTML5)) ?? '');
$section = function (string $html, string $id): string {
    $start = strpos($html, 'id="'.$id.'"');
    expect($start)->not->toBeFalse($id);
    $rest = substr($html, (int) $start);
    $end = preg_match('/<\/(section|footer)>/', $rest, $m, PREG_OFFSET_CAPTURE) ? $m[0][1] : false;

    return $end === false ? $rest : substr($rest, 0, $end);
};
$sections = ['top', 'promises', 'how', 'product', 'roles', 'nigeria', 'safety', 'rob', 'judges', 'start'];

it('frames WaybillSafe as a platform in the hero, with the owner\'s words in two single lang keys', function () use ($page, $text, $section) {
    $html = $page();
    $hero = $section($html, 'top');

    expect(__('landing.hero.title'))->toBe('The trust layer for Nigeria\'s chat-to-motor-park trade.')
        ->and(__('landing.hero.sub', ['vendor' => RoleLabel::inSentence('seller'), 'buyer' => RoleLabel::inSentence('buyer')]))->toBe('WaybillSafe runs the whole deal between a chat vendor, a buyer and the motor parks in between: a locked deal link, the buyer\'s money in a hold, a handover and a deadline at every park, and one split payout when the buyer gives the code.')
        ->and(substr_count($html, '<h1'))->toBe(1)
        ->and($hero)->toMatch('/<h1[^>]*>\s*The trust layer for Nigeria&#039;s chat-to-motor-park trade\.\s*<\/h1>/')
        ->and($text($hero))->toContain(__('landing.hero.sub', ['vendor' => RoleLabel::inSentence('seller'), 'buyer' => RoleLabel::inSentence('buyer')]))
        ->and($text($hero))->toContain('Sandbox: no real money moves · Sign up with a phone number')
        ->and(substr_count($text($hero), 'Real app · sandbox data'))->toBe(1);
});

it('has Sign up as the primary action and the judges button as the other in the hero, both warmed', function () use ($page, $section) {
    $hero = $section($page(), 'top');

    expect($hero)->toMatch('/<a class="wb-button" data-warm href="[^"]*sign-up[^"]*">\s*Sign up\s*<\/a>/')
        ->and($hero)->toMatch('/<a class="wb-button wb-button--secondary" data-warm href="[^"]*judge\/signup[^"]*">\s*Judges: try the sandbox\s*<\/a>/');
});

it('shows the real product in the hero: the judge console in a browser frame and the buyer\'s phone over it, the console loaded first', function () use ($page, $section) {
    $hero = $section($page(), 'top');
    preg_match_all('/<img\b[^>]*>/', $hero, $imgs);

    expect($imgs[0])->toHaveCount(2)
        ->and($hero)->toContain('wb-v3-browser')->and($hero)->toContain('wb-v3-phone')
        ->and($imgs[0][0])->toContain('src="/images/landing/hero-console.webp"')->toContain('fetchpriority="high"')->not->toContain('loading="lazy"')
        ->and($imgs[0][1])->toContain('src="/images/landing/hero-buyer-pay.webp"')->not->toContain('loading="lazy"');
});

it('docks four proof pairs under the hero copy, label on top and value below', function () use ($page, $text, $section) {
    $hero = $section($page(), 'top');

    expect(substr_count($hero, '<dt'))->toBe(4)->and(substr_count($hero, '<dd'))->toBe(4);
    foreach (['Buyer\'s money', 'Held until a code is given', 'Paid ₦5,000 on either code', 'Five tries, then a 15-minute lock', 'Platform fee', '1.5% of the item price'] as $needle) {
        expect($text($hero))->toContain($needle);
    }
});

it('has the hero, eight sections and the close in the order of the plan, each with its own heading', function () use ($page, $sections) {
    $html = $page();
    $at = array_map(fn (string $id): int|false => strpos($html, 'id="'.$id.'"'), $sections);

    expect(in_array(false, $at, true))->toBeFalse()
        ->and($at)->toBe(collect($at)->sort()->values()->all())
        ->and(substr_count(explode('</main>', $html)[0], '<section'))->toBe(9)
        ->and($html)->toMatch('/<footer class="closing[^"]*" id="start" aria-labelledby="start-title"/');
    foreach (array_slice($sections, 1) as $id) {
        expect($html)->toContain('aria-labelledby="'.$id.'-title"')->and($html)->toMatch('/<h2 id="'.$id.'-title"/');
    }
});

it('gives every image width, height, alt text and the webp file it names, lazy below the fold, under 600 KB in total', function () use ($page) {
    preg_match_all('/<img\b[^>]*>/', $page(), $imgs);
    $files = [];

    expect(count($imgs[0]))->toBeGreaterThanOrEqual(13);
    foreach ($imgs[0] as $i => $tag) {
        expect($tag)->toMatch('/\bwidth="\d+"/')->and($tag)->toMatch('/\bheight="\d+"/')->and($tag)->toMatch('/\balt="[^"]{12,}"/')
            ->and($tag)->toMatch('/src="\/images\/landing\/[a-z0-9-]+\.webp"/');
        preg_match('/src="([^"]+)"/', $tag, $src);
        expect(public_path(ltrim($src[1], '/')))->toBeFile();
        [$w, $h] = getimagesize(public_path(ltrim($src[1], '/')));
        preg_match('/width="(\d+)"/', $tag, $tw);
        preg_match('/height="(\d+)"/', $tag, $th);
        expect([(int) $tw[1], (int) $th[1]])->toBe([$w, $h], $src[1]);
        if ($i >= 2) {
            expect($tag)->toContain('loading="lazy"')->not->toContain('fetchpriority');
        }
        $files[$src[1]] = filesize(public_path(ltrim($src[1], '/')));
    }
    expect(array_sum($files))->toBeLessThan(600 * 1024);
});

it('makes three promises, one per party', function () use ($page, $text, $section) {
    $s = $section($page(), 'promises');

    expect($text($s))->toContain('Three promises on every deal')->and(substr_count($s, '<li'))->toBe(3)
        ->and($text($s))->toContain('The buyer pays into a hold, opens the carton, then decides.')
        ->and($text($s))->toContain('The driver is paid for the trip whatever the buyer finds in the box.');
});

it('moves a deal in four numbered steps and shows where the ₦155,000 goes on release and on reject', function () use ($page, $text, $section) {
    $s = $section($page(), 'how');
    $words = $text($s);

    expect(substr_count($s, 'class="wb-v3-step"'))->toBe(4)->and($s)->toContain('<ol');
    foreach (['Send the deal link', 'Pay into the hold', 'Hand it to the driver', 'Open the carton, then give a code', 'Where the ₦155,000 goes', '₦145,000', '₦10,000', '24 hours', '72 hours'] as $needle) {
        expect($words)->toContain($needle);
    }
    expect($s)->toContain('src="/images/landing/how-split.webp"')->and($s)->toContain('href="'.url('/about').'#return-fee"');
});

it('shows six parts of every deal, each with a real screenshot', function () use ($page, $text, $section) {
    $s = $section($page(), 'product');

    expect(substr_count($s, '<li class="wb-v3-card'))->toBe(6)->and(substr_count($s, '<img'))->toBe(6);
    foreach (['Locks the terms with a fingerprint', 'Holds the money until a code', 'Gives the buyer two codes', 'Takes the code on a keypad', 'Pays everyone in one split', 'Keeps a ledger that balances', '₦147,750'] as $needle) {
        expect($text($s))->toContain($needle);
    }
});

it('names the five people with the labels from config/roles.php', function () use ($page, $text, $section) {
    $s = $section($page(), 'roles');
    $words = $text($s);

    expect($words)->toContain('Five people. One waybill.')->and(substr_count($s, 'class="wb-v3-role"'))->toBe(5)
        ->and($words)->toContain(RoleLabel::for('seller'))->toContain(RoleLabel::for('buyer'))->toContain(RoleLabel::for('carrier'))
        ->and($words)->toContain(RoleLabel::for('resolver'))->toContain('Vendors and drivers add a payout account first.')
        ->and(RoleLabel::for('seller'))->toBe('Chat vendor')->and(RoleLabel::for('carrier'))->toBe('Motor Park Driver');
});

it('fits how goods move in Nigeria: five local facts and the pay screen at desktop', function () use ($page, $text, $section) {
    $s = $section($page(), 'nigeria');

    expect(substr_count($s, '<h3'))->toBe(5)->and($text($s))->toContain('Jibowu and Ojota in Lagos')->toContain('15,500,000 kobo')
        ->and($s)->toContain('src="/images/landing/nigeria-pay.webp"');
});

it('keeps every line of the honesty block, the MCP rule once, and uses "escrow" only in the honesty line', function () use ($page, $text, $section) {
    $html = $page();
    $s = $section($html, 'safety');
    $words = $text($s);

    foreach ([
        'Payments run on a deterministic sandbox processor: no live Paystack and no real money.',
        'Holding customers\' money in production needs a CBN-licensed escrow or trustee partner. This project is a ledger and approval-gate package, not a deposit holder.',
        'Disputes are decided by a person.',
        'SMS is simulated: phone check codes, invites and deal notices go to your in-app inbox, so the phone check proves nothing about who owns the number.',
        'Codes are four digits, 10,000 values. A real launch would use longer codes or the buyer\'s own payment check.',
    ] as $line) {
        expect($words)->toContain($line);
    }
    expect(substr_count($text($html), 'Your AI can draft. Only you can approve. Only Warden can pay.'))->toBe(1)
        ->and(preg_match_all('/escrow/i', $text($html)))->toBe(1)
        ->and($s)->toContain('src="/images/landing/safety-inspector.webp"');
});

it('invites a heist: the live counter with its fallback, the five attacks, the result and the judges button', function () use ($page, $text, $section) {
    $html = $page();
    $s = $section($html, 'rob');

    expect($s)->toContain('data-heist-total')->and($text($s))->toContain('Every try is counted here.')
        ->and(substr_count($s, '<li'))->toBe(5)
        ->and($text($s))->toContain('Duplicate webhook')->toContain('Hostile agent')->toContain('₦310,000')
        ->and($s)->toContain('href="'.route('warden-kobo.judge.signup').'"')
        ->and($html)->toContain('<script src="/js/heist-total.js" defer></script>')
        ->and(file_get_contents(public_path('js/heist-total.js')))->toBe(file_get_contents(base_path('../packages/warden-kobo/resources/js/heist-total.js')));
});

it('offers every judge a private sandbox and the fixed dollar rate', function () use ($page, $text, $section) {
    $s = $section($page(), 'judges');

    expect(substr_count($s, '<h3'))->toBe(4)->and($text($s))->toContain('Show dollars uses a fixed rate of ₦1,400 = $1.')
        ->and($text($s))->toContain('Real app · sandbox data')->and($s)->toContain('src="/images/landing/judges-console.webp"');
});

it('closes with Sign up and the judges button and a footer of real links only, with the unlinked built-on line', function () use ($page, $text, $section) {
    $html = $page();
    $foot = $section($html, 'start');

    expect($foot)->toContain('href="'.route('warden-kobo.member.signup').'"')->and($text($foot))->toContain('A full deal, from chat link to payout')
        ->and($text($foot))->toContain('© 2026 WaybillSafe · Sandbox demo: no real money moves · Built on the open-source Warden + Kobo package.')
        ->and($foot)->not->toMatch('/<a[^>]*>[^<]*Built on/')
        ->and($foot)->toContain('href="'.url('/about').'"')
        ->and(trim(explode('</footer>', $html)[1] ?? ''))->toBe('</body>'.PHP_EOL.'</html>'); // footer.closing is the page's last block
    preg_match_all('/href="#([a-z-]+)"/', $html, $anchors);
    foreach (array_unique($anchors[1]) as $id) {
        expect($html)->toContain('id="'.$id.'"');
    }
    foreach (['/about', '/about#numbers', '/about#return-fee', '/about#faq'] as $path) {
        expect($foot)->toContain('href="'.url($path).'"');
    }
});

it('never names the other app or a chat app, and invents nothing', function () use ($page, $text) {
    $words = strtolower($text($page()));

    expect($words)->not->toMatch('/inputrun|input-run|whatsapp/');
    foreach (['testimonial', 'trusted by', 'as seen', 'featured in', 'press release', 'zenith', 'gtbank', 'access bank', 'first bank', 'uba', 'opay', 'flutterwave', 'monnify', 'moniepoint', 'kuda'] as $banned) {
        expect(preg_match('/\b'.preg_quote($banned, '/').'\b/', $words))->toBe(0, $banned);
    }
    expect($words)->not->toMatch('/\d+\s?% of (users|buyers|sellers|deals)/');
});

it('makes no third-party request: no external src, link, script or font, no inline script and no emoji', function () use ($page) {
    $html = $page();
    preg_match_all('/(?:src|href|action)="(https?:)?\/\/([^"\/]+)/', $html, $m);
    $own = [parse_url(url('/'), PHP_URL_HOST)];
    $hosts = array_values(array_unique(array_filter($m[2], fn (string $h): bool => ! in_array($h, $own, true))));

    expect($hosts)->toBe([])
        ->and(ThirdPartyFonts::violations($html))->toBe([])
        ->and($html)->not->toMatch('/<script\b(?![^>]*\bsrc="\/js\/)/')
        ->and(preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $html))->toBe(0);
});

it('draws status with a word and an icon, and keeps every icon in the sprite', function () use ($page) {
    $sprite = (string) file_get_contents(resource_path('views/partials/icons.blade.php'));

    expect(IconLint::missing([resource_path('views')], $sprite))->toBe([])
        ->and($page())->toContain('wk-chip');
});

it('enters the hero once and stops the motion for people who ask for less', function () use ($page) {
    $css = (string) file_get_contents(resource_path('css/app.css'));

    expect($page())->toContain('wb-m-enter')
        ->and($css)->toMatch('/prefers-reduced-motion: reduce\)\s*\{[^}]*wb-m-enter[^}]*animation: none/s')
        ->and($css)->not->toContain('IntersectionObserver');
});

it('shows no raw translation key, has a skip link and a labelled main landmark', function () use ($page) {
    $html = $page();

    expect($html)->not->toMatch('/landing\.[a-z_.]+/')
        ->and($html)->toContain('href="#main"')->and($html)->toContain('<main id="main"')->and($html)->toContain('<html lang="en">')
        ->and($html)->toContain('name="description"');
});

it('pins every naira figure on the page to the planner and the app config, so no number is invented', function () use ($page) {
    $sample = config('escrow.sample');
    $payload = Warden::previewPayload(['parties' => ['approver' => 'b', 'seller' => 's', 'carrier' => 'c'], 'item' => ['description' => 'x', 'amount_minor' => $sample['item_minor']], 'carrier_fee_minor' => $sample['carrier_fee_minor'], 'fee_bps' => config('escrow.fee_bps'), 'payout_accounts' => []]);
    $allowed = [0, $payload['total_minor'], 2 * $payload['total_minor'], $sample['item_minor'], $sample['carrier_fee_minor'], 140_000];
    foreach (['release', 'reject_returned', 'not_returned', 'cancel'] as $outcome) {
        $plan = PayoutPlanner::projectDraft($payload, $outcome);
        $allowed[] = $plan->refundMinor;
        foreach ($plan->captures as $leg) {
            $allowed[] = $leg['amount_minor'];
        }
    }
    $reject = PayoutPlanner::projectDraft($payload, 'reject_returned');
    $allowed[] = array_sum(array_column($reject->captures, 'amount_minor'));
    $known = array_map(fn (int $k): string => NairaFormatter::forRole($k), array_unique($allowed));
    preg_match_all('/₦\d{1,3}(?:,\d{3})*(?:\.\d+)?/u', html_entity_decode(strip_tags($page())), $m);

    expect(config('escrow.fee_bps'))->toBe(150)
        ->and(array_values(array_diff(array_unique($m[0]), $known)))->toBe([])
        ->and(147_750 + 5_000 + 2_250)->toBe(155_000)->and(145_000 + 10_000)->toBe(155_000);
});

it('keeps the honesty block, the numbers and three short questions on About (in-app review 10h)', function () use ($text) {
    $html = (string) test()->get('/about')->assertOk()->getContent();
    $words = $text($html);

    foreach (['₦155,000', '₦147,750', '₦2,250', '₦145,000', '₦10,000', '1.5% of the item price', 'Your AI can draft. Only you can approve. Only Warden can pay.', 'no live Paystack', 'licensed escrow or trustee partner', 'Disputes are decided by a person', 'no real SMS is sent'] as $needle) {
        expect($words)->toContain($needle);
    }
    foreach (['seller', 'buyer', 'carrier', 'destination', 'resolver'] as $role) {
        expect($words)->toContain(RoleLabel::inSentence($role));
    }
    expect(substr_count($html, '<details'))->toBe(3)->and(substr_count($html, '<summary'))->toBe(3)
        ->and(str_word_count(strip_tags(explode('</main>', explode('<main', $html)[1])[0])))->toBeLessThan(360);
});

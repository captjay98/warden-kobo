<?php

declare(strict_types=1);

use App\Support\RoleLabel;
use WardenKobo\Escrow\PayoutPlanner;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Testing\ThirdPartyFonts;
use WardenKobo\Ui\IconLint;
use WardenKobo\Warden\Warden;

// M0 landing v4 (docs/ui/screens.md, docs/ui/landing-v4/waybill-safe-copy.md, R19.1): the product marketed to online vendors, buyers
// and drivers, with judge material only in #judges and the heist. Copy, sections, images and links; the look is checked in
// e2e/marketing-waybill-safe.spec.ts. Amounts appear once, inside the Example card of #money, and are pinned to the planner.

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
// The one worked example (rule 1 of the owner's v4 review): the block marked data-example inside #money.
$example = function (string $html): string {
    expect(preg_match('/<div class="wb-v4-example"[^>]*data-example>.*?<!-- \/example -->/s', $html, $m))->toBe(1);

    return $m[0];
};
$sections = ['top', 'promises', 'how', 'money', 'product', 'roles', 'nigeria', 'safety', 'rob', 'judges', 'start'];

it('frames WaybillSafe as a platform in the hero with a plain sub-line, both in single lang keys', function () use ($page, $text, $section) {
    $html = $page();
    $hero = $section($html, 'top');
    $sub = __('landing.hero.sub', ['vendor' => RoleLabel::inSentence('seller')]);

    expect(__('landing.hero.title'))->toBe('The trust layer for Nigeria\'s online trade.')
        ->and($sub)->toBe('Your money waits in a hold while the parcel travels by motor park. The online vendor is paid only after you open the carton and say it\'s right.')
        ->and(substr_count($html, '<h1'))->toBe(1)
        ->and($hero)->toMatch('/<h1[^>]*>\s*The trust layer for Nigeria&#039;s online trade\.\s*<\/h1>/')
        ->and($text($hero))->toContain($sub)
        ->and($text($hero))->toContain('Sandbox: no real money moves · Sign up with a phone number')
        ->and(substr_count($text($hero), 'Real app · sandbox data'))->toBe(0);
});

it('has Sign up as the primary action and the judges button as the other in the hero, both warmed', function () use ($page, $section) {
    $hero = $section($page(), 'top');

    expect($hero)->toMatch('/<a class="wb-button" data-warm href="[^"]*sign-up[^"]*">\s*Sign up\s*<\/a>/')
        ->and($hero)->toMatch('/<a class="wb-button wb-button--secondary" data-warm href="[^"]*judge\/signup[^"]*">\s*Judges: try the sandbox\s*<\/a>/');
});

it('shows only the buyer\'s phone in the hero: one image, loaded first, no console and no proof strip', function () use ($page, $section) {
    $hero = $section($page(), 'top');
    preg_match_all('/<img\b[^>]*>/', $hero, $imgs);

    expect($imgs[0])->toHaveCount(1)
        ->and($imgs[0][0])->toContain('src="/images/landing/hero-phone.webp"')->toContain('fetchpriority="high"')->not->toContain('loading="lazy"')
        ->and($hero)->toContain('wb-v3-phone')->not->toContain('wb-v3-browser')->not->toContain('<dl')
        ->and($hero)->not->toContain('Held until a code is given')->not->toContain('Five tries, then a 15-minute lock');
});

it('has the hero, nine sections and the close in the order of the plan, each with its own heading', function () use ($page, $sections) {
    $html = $page();
    $at = array_map(fn (string $id): int|false => strpos($html, 'id="'.$id.'"'), $sections);

    expect(in_array(false, $at, true))->toBeFalse()
        ->and($at)->toBe(collect($at)->sort()->values()->all())
        ->and(substr_count(explode('</main>', $html)[0], '<section'))->toBe(10)
        ->and($html)->toMatch('/<footer class="closing[^"]*" id="start" aria-labelledby="start-title"/');
    foreach (array_slice($sections, 1) as $id) {
        expect($html)->toContain('aria-labelledby="'.$id.'-title"')->and($html)->toMatch('/<h2 id="'.$id.'-title"/');
    }
});

it('never states the demo deal as product fact: amounts only inside the one Example card, no demo route, no judge framing outside #judges', function () use ($page, $text, $section, $example) {
    $html = $page();
    $judges = $section($html, 'judges');
    $rest = $text(str_replace([$example($html), $judges], '', $html));
    preg_match_all('/\balt="([^"]*)"/', $html, $alts);

    expect($rest)->not->toContain('₦')
        ->and(implode(' ', $alts[1]))->not->toContain('₦')
        ->and(strtolower($text($html)))->not->toMatch('/every judge starts|jibowu to kawo|lagos to kaduna|chat-to-motor-park|chat vendor|chat sale/')
        ->and(strtolower($rest))->not->toMatch('/\bjudge console\b|judge mode/')
        ->and($text($example($html)))->toStartWith('Example');
});

it('types no deadline duration: every step has a deadline, and the hours live only on the Time Machine buttons in #judges', function () use ($page, $text, $section) {
    $html = $page();
    $outside = $text(str_replace($section($html, 'judges'), '', $html));

    expect($outside)->not->toMatch('/\b\d+\s*(hours?|hrs?|days?|h)\b/i')
        ->and($text($section($html, 'how')))->toContain('Every step has a deadline')
        ->and($text($section($html, 'judges')))->toContain('Jump 24, 48 or 72 hours');
});

it('gives every image width, height, alt text and the webp file it names, lazy below the fold, under 600 KB in total', function () use ($page) {
    preg_match_all('/<img\b[^>]*>/', $page(), $imgs);
    $files = [];

    expect(count($imgs[0]))->toBe(10);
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

it('promises each person on the route the benefit they get, labels from config/roles.php', function () use ($page, $text, $section) {
    $s = $section($page(), 'promises');
    $words = $text($s);

    expect($words)->toContain('Every side of the sale is covered')->and(substr_count($s, 'class="wb-v4-stop"'))->toBe(3)->and($s)->toContain('<ol')
        ->and($words)->toContain(RoleLabel::for('seller'))->toContain(RoleLabel::for('carrier'))->toContain(RoleLabel::for('buyer'))
        ->and($words)->toContain('Ship to a buyer you have never met')->toContain('Get paid for every trip')->toContain('See the goods before anyone is paid');
});

it('shows how WaybillSafe works for a real sale in four numbered steps', function () use ($page, $text, $section) {
    $s = $section($page(), 'how');

    expect(substr_count($s, 'class="wb-v3-step"'))->toBe(4)->and($s)->toContain('<ol')->and($text($s))->toContain('How WaybillSafe works');
    foreach (['Send a deal link', 'Pay into the hold', 'Hand it to the driver', 'Open the carton, then give a code'] as $needle) {
        expect($text($s))->toContain($needle);
    }
});

it('explains where the money goes in general terms, with one labelled worked example and the return-fee rule', function () use ($page, $text, $section, $example) {
    $html = $page();
    $s = $section($html, 'money');
    $card = $text($example($html));

    expect($text($s))->toContain('Where the money goes')->toContain('On release')->toContain('On reject')->toContain('On cancel')
        ->toContain('1.5% platform fee')->toContain('The driver is paid for the trip there and back, from the hold.')
        ->and($s)->toContain('data-example')->and($s)->toContain('href="'.url('/about').'#return-fee"');
    foreach (['₦150,000', '₦5,000', '₦155,000', '₦147,750', '₦2,250', '₦10,000', '₦145,000'] as $amount) {
        expect($card)->toContain($amount);
    }
});

it('shows six things WaybillSafe does, each with a real member screen, no console chrome', function () use ($page, $text, $section) {
    $s = $section($page(), 'product');

    expect(substr_count($s, '<li class="wb-v3-card'))->toBe(6)->and(substr_count($s, '<img'))->toBe(6)->and($s)->not->toContain('wb-v3-browser__bar');
    foreach (['Locks the terms before payment', 'Keeps the money out of reach', 'Records the handover', 'Gives the buyer two codes', 'Takes the code on the driver\'s phone', 'Pays everyone in one go'] as $needle) {
        expect($text($s))->toContain($needle);
    }
    foreach (['product-pay', 'product-hold', 'product-dispatch', 'product-codes', 'product-keypad', 'product-split'] as $img) {
        expect($s)->toContain('src="/images/landing/'.$img.'.webp"');
    }
});

it('names the five people with the labels from config/roles.php and no jargon', function () use ($page, $text, $section) {
    $s = $section($page(), 'roles');
    $words = $text($s);

    expect($words)->toContain('Five people. One waybill.')->and(substr_count($s, 'class="wb-v3-role"'))->toBe(5)
        ->and($words)->toContain(RoleLabel::for('seller'))->toContain(RoleLabel::for('buyer'))->toContain(RoleLabel::for('carrier'))
        ->and($words)->toContain(RoleLabel::for('resolver'))->toContain('Vendors and drivers add a payout account first.')
        ->and($words)->toContain('Accepts the vendor\'s invite in the inbox')->toContain('Park staff see only the parcels for their own park.')
        ->and($words)->not->toContain('never from the phone')
        ->and(RoleLabel::for('seller'))->toBe('Online vendor')->and(RoleLabel::for('proposer'))->toBe('Online vendor')->and(RoleLabel::for('carrier'))->toBe('Motor Park Driver');
});

it('fits how goods move in Nigeria: the parks from config/parks.php as where it works today, beside the vendor\'s New deal form', function () use ($page, $text, $section) {
    $s = $section($page(), 'nigeria');
    $words = $text($s);

    expect(substr_count($s, '<h3'))->toBe(5)->and($words)->toContain('Six motor parks today')
        ->and(count(config('parks')))->toBe(6)
        ->and($words)->not->toContain('kobo is stored')->not->toContain('share sheet')
        ->and($s)->toContain('src="/images/landing/nigeria-create.webp"');
    foreach (config('parks') as $park) {
        expect($words)->toContain($park['short'])->toContain($park['city']);
    }
});

it('keeps every line of the honesty block, the MCP rule once in user terms, the checks card, and "escrow" only in the honesty line', function () use ($page, $text, $section) {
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
        ->and($words)->toContain('Let your own AI assistant quote prices, draft deal links, track them and cancel them. It cannot approve, pay or see a code.')
        ->and(preg_match_all('/escrow/i', $text($html)))->toBe(1)
        ->and($words)->not->toContain('the approval gate inside')
        ->and(substr_count($s, 'class="wb-v4-check"'))->toBe(3)->and($words)->toContain('If one fails: nothing is paid, and a person decides.');
});

it('dares the reader to rob a deal: no amount in the heading, the live counter, the Break It attack names, the result and the judges button', function () use ($page, $text, $section) {
    $html = $page();
    $s = $section($html, 'rob');
    $words = $text($s);
    preg_match('/<h2[^>]*>(.*?)<\/h2>/s', $s, $h2);

    expect($text($h2[1]))->toBe('Rob this deal if you can')
        ->and($s)->toContain('data-heist-total')->and($words)->toContain('Every try is counted here.')
        ->and(substr_count($s, '<li'))->toBe(5)
        ->and($words)->not->toContain('database rows')
        ->and($s)->toContain('href="'.route('warden-kobo.judge.signup').'"')
        ->and($html)->toContain('<script src="/js/heist-total.js" defer></script>')
        ->and(file_get_contents(public_path('js/heist-total.js')))->toBe(file_get_contents(base_path('../packages/warden-kobo/resources/js/heist-total.js')));
    foreach (['duplicate_webhook', 'double_release', 'price_changed', 'account_swapped', 'hostile_agent', 'guess_code', 'edit_payload', 'fee_at_door'] as $move) {
        expect($words)->toContain(__('wk::heist.moves.'.$move));
    }
});

it('offers every judge a private sandbox: the console\'s own role tabs, the Time Machine buttons and the fixed dollar rate', function () use ($page, $text, $section) {
    $s = $section($page(), 'judges');
    $words = $text($s);
    $tabs = (array) config('warden-kobo.console.roles');

    expect(substr_count($s, '<h3'))->toBe(4)->and($words)->toContain('Show dollars uses a fixed rate of ₦1,400 = $1.')
        ->and(count($tabs))->toBe(5)->and($words)->toContain('Play all five roles')
        ->and($words)->toContain('Real app · sandbox data')->and($s)->toContain('src="/images/landing/judges-console.webp"')
        ->and(\WardenKobo\Money\Fx::LABEL)->toContain('₦1,400 = $1');
    foreach ($tabs as $tab) {
        expect($words)->toContain(strtolower($tab['label']));
    }
});

it('closes with Sign up and the judges button and a footer of real links only, with the unlinked built-on line', function () use ($page, $text, $section) {
    $html = $page();
    $foot = $section($html, 'start');

    expect($foot)->toContain('href="'.route('warden-kobo.member.signup').'"')->and($text($foot))->toContain('Your next online sale, paid safely')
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

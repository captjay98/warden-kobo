<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Livewire\Livewire;
use WardenKobo\Livewire\SignIn;
use WardenKobo\Livewire\SignUp;
use WardenKobo\Livewire\VerifyPhone;
use WardenKobo\Ui\NoLookScanner;

// 16A.2 (R21.12, R24, R19.11): the account components, with no look values, a text-and-icon status on everything that has one,
// the simulated-SMS label, named fields in keyboard order, and tap targets the app theme sizes through one class.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    view()->share('errors', new ViewErrorBag());
});

/** @return list<string> the tag names of the form controls, in document order */
function wkControlOrder(string $html): array
{
    preg_match_all('/<(input|button|select|textarea|a)\b[^>]*>/i', $html, $m);

    return array_map('strtolower', $m[1]);
}

it('renders sign-up, sign-in and verify-phone as components with a label for every field', function (string $tag, array $fields) {
    $html = Blade::render("<x-wk::{$tag} />");

    foreach ($fields as $id) {
        expect($html)->toContain("id=\"{$id}\"")->toContain("for=\"{$id}\"");
    }
    // The simulated-SMS honesty note sits in the phone hint (sign-up, sign-in) or the code hint (verify), not in the foot.
    expect($html)->toContain('No real SMS is sent in this sandbox.')->not->toContain('wk-note');
})->with([
    'sign-up' => ['sign-up', ['su-name', 'su-phone', 'su-password']],
    'sign-in' => ['sign-in', ['si-phone', 'si-password']],
    'verify-phone' => ['verify-phone', ['vp-code']],
]);

it('keeps the fields in keyboard order: fields first, the one primary action next, links after', function () {
    $up = wkControlOrder(Blade::render('<x-wk::sign-up />'));
    $in = wkControlOrder(Blade::render('<x-wk::sign-in />'));
    $vp = wkControlOrder(Blade::render('<x-wk::verify-phone />'));

    expect(array_slice($up, 0, 4))->toBe(['input', 'input', 'input', 'button'])
        ->and(array_slice($in, 0, 3))->toBe(['input', 'input', 'button'])
        ->and(array_slice($vp, 0, 2))->toBe(['input', 'button']);
});

it('marks every interactive element of the account components as a sized tap target', function (string $tag) {
    $html = Blade::render("<x-wk::{$tag} />");
    preg_match_all('/<(?:button|a)\b[^>]*>/i', $html, $m);

    expect($m[0])->not->toBe([]);
    foreach ($m[0] as $element) {
        expect($element)->toMatch('/class="[^"]*\bwk-tap\b/');
    }
})->with(['sign-up', 'sign-in', 'verify-phone']);

it('lets the Livewire screens delegate to the components', function () {
    expect(Livewire::test(SignUp::class)->html())->toContain('su-name')->toContain('wk-tap')
        ->and(Livewire::test(SignIn::class)->html())->toContain('si-phone')
        ->and(Livewire::test(VerifyPhone::class)->html())->toContain('vp-code');
});

it('unread-badge shows nothing for zero, the count with a spoken name otherwise, and caps at 99+', function () {
    expect(trim(Blade::render('<x-wk::unread-badge :count="0" />')))->toBe('');

    $three = Blade::render('<x-wk::unread-badge :count="3" />');
    expect($three)->toContain('>3<')->toContain('3 unread messages');

    expect(Blade::render('<x-wk::unread-badge :count="1" />'))->toContain('1 unread message')->not->toContain('1 unread messages')
        ->and(Blade::render('<x-wk::unread-badge :count="250" />'))->toContain('99+')->toContain('250 unread messages');
});

it('inbox lists messages newest first with a New label and icon on unread ones, never by colour alone', function () {
    $messages = [
        (object) ['id' => 2, 'kind' => 'invite', 'body' => 'Ada invites you. <b>x</b>', 'delivered_at' => '2026-11-16T09:51:00+00:00', 'unread' => true],
        (object) ['id' => 1, 'kind' => 'otp', 'body' => 'Code sent.', 'delivered_at' => '2026-11-16T09:30:00+00:00', 'unread' => false],
    ];
    $html = Blade::render('<x-wk::inbox :messages="$m" :has-more="false" />', ['m' => $messages]);

    expect($html)->toContain('Simulated SMS: no real message is sent')
        ->and($html)->toContain('Ada invites you. &lt;b&gt;x&lt;/b&gt;')->not->toContain('<b>x</b>')
        ->and(substr_count($html, 'wk-inbox__new'))->toBe(1)
        ->and($html)->toContain('>New<')->toContain('href="#i-')
        ->and(strpos($html, 'Ada invites you'))->toBeLessThan(strpos($html, 'Code sent.'));
});

it('inbox says so when it is empty and offers older messages only when there are more', function () {
    $empty = Blade::render('<x-wk::inbox :messages="[]" :has-more="false" />');
    $more = Blade::render('<x-wk::inbox :messages="[]" :has-more="true" more-href="/inbox?page=2" />');

    expect($empty)->toContain('No messages yet')->not->toContain('Older messages')
        ->and($more)->toContain('href="/inbox?page=2"')->toContain('Older messages');
});

it('invite-row shows who invited, the role, a status chip with text, the time left and accept and decline', function () {
    $now = CarbonImmutable::parse('2026-11-16T12:00:00Z');
    $invite = (object) ['inviteId' => 7, 'fromName' => 'Ada Okoro', 'deadline' => $now->addHours(71), 'summary' => 'Jibowu to Kawo, fee ₦5,000'];
    $html = Blade::render('<x-wk::invite-row :invite="$i" role-label="Carrier" :now="$n" />', ['i' => $invite, 'n' => $now]);

    expect($html)->toContain('Ada Okoro')->toContain('Carrier')->toContain('Jibowu to Kawo, fee ₦5,000')
        ->and($html)->toContain('wk-chip--waiting')->toContain('71h')
        ->and($html)->toContain('wire:click="acceptInvite(7)"')->toContain('wire:click="declineInvite(7)"')
        ->and(substr_count($html, 'wk-tap'))->toBeGreaterThanOrEqual(2);
});

it('holds no look value in any of the new component views', function () {
    $dir = dirname(__DIR__, 2).'/resources/views/components';
    foreach (['sign-up', 'sign-in', 'verify-phone', 'inbox', 'invite-row', 'unread-badge'] as $name) {
        $path = "{$dir}/{$name}.blade.php";
        expect(is_file($path))->toBeTrue("{$name} component is missing");
        expect(NoLookScanner::violations((string) file_get_contents($path)))->toBe([], "{$name} holds a look value");
    }
});

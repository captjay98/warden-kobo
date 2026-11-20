<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Livewire\Livewire;
use Tests\Support\Judge;
use Tests\Support\Orders;
use WardenKobo\Livewire\Console;
use WardenKobo\Workspace\CurrentWorkspace;

// Guard for in-app review problem 1: no screen may print a raw translation key ("landing.ticket.head") as if it were words. Landing v2
// (0b6fc9e) removed lang keys that an account page still read; this fails the moment any screen does that again.

uses(DatabaseMigrations::class);

const RAW_KEY = '/\b(landing|accounts|console|about|outcomes|next|inbox|wk)\.[a-z_]+\.[a-z_.0-9]+/i';

beforeEach(fn () => config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32))));
afterEach(fn () => CurrentWorkspace::clear());

function wkRawKeys(string $html): array
{
    // Only visible text counts: drop markup, scripts and style.
    $text = preg_replace(['/<script\b.*?<\/script>/is', '/<style\b.*?<\/style>/is', '/<[^>]+>/'], ' ', $html);
    preg_match_all(RAW_KEY, html_entity_decode((string) $text), $m);

    return array_values(array_unique($m[0]));
}

it('prints no raw translation key on any public or account screen', function (string $path) {
    expect(wkRawKeys((string) $this->get($path)->assertOk()->getContent()))->toBe([], $path);
})->with(['/', '/about', '/sign-up', '/sign-in', '/judge/signup', '/judge/login']);

it('prints no raw translation key on the console or any role screen', function () {
    $judge = Judge::make();
    Orders::funded($judge);
    $this->actingAs($judge);

    expect(wkRawKeys((string) $this->get('/console')->assertOk()->getContent()))->toBe([], 'console');
    foreach ((array) config('warden-kobo.console.roles') as $role) {
        expect(wkRawKeys(Livewire::test(Console::class)->call('chooseRole', $role['key'])->html()))->toBe([], 'console role '.$role['key']);
    }
});

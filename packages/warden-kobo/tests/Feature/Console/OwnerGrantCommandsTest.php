<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Parties\Parties;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Tests\Support\PartyWorld;
use WardenKobo\Tests\Support\SourceScan;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

// 16.9 (R22.5, design 20.9): the owner makes accounts and grants from the command line. No web route does.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    $this->clock = new FakeClock(CarbonImmutable::parse('2026-11-20T12:00:00Z'));
    app()->instance(Engine::BASE_CLOCK, $this->clock);
});

it('warden:member creates a verified member in the live workspace with the given password', function () {
    $exit = Artisan::call('warden:member', ['phone' => '0803 555 0101', 'name' => 'Staff One', '--password' => 'a-long-password']);

    $row = DB::table('users')->where('phone', '+2348035550101')->first();
    expect($exit)->toBe(0)->and($row->kind)->toBe('member')->and($row->name)->toBe('Staff One')->and($row->phone_verified_at)->not->toBeNull()
        ->and((int) $row->workspace_id)->toBe(Workspace::live()->id)->and(Hash::check('a-long-password', $row->password))->toBeTrue()
        ->and(Artisan::output())->not->toContain('a-long-password');
});

it('warden:member generates a password and prints it once when none is given', function () {
    Artisan::call('warden:member', ['phone' => '08035550102', 'name' => 'Staff Two']);

    $out = Artisan::output();
    preg_match('/password: (\S+)/i', $out, $m);
    expect($m[1] ?? '')->toHaveLength(12)->and(Hash::check($m[1], (string) DB::table('users')->where('phone', '+2348035550102')->value('password')))->toBeTrue();
});

it('warden:member leaves an existing member untouched and refuses a bad phone or a short password', function () {
    Artisan::call('warden:member', ['phone' => '08035550103', 'name' => 'First', '--password' => 'first-password']);
    $hash = DB::table('users')->where('phone', '+2348035550103')->value('password');

    expect(Artisan::call('warden:member', ['phone' => '08035550103', 'name' => 'Second', '--password' => 'second-password']))->toBe(0)
        ->and(DB::table('users')->where('phone', '+2348035550103')->value('password'))->toBe($hash)
        ->and(DB::table('users')->where('phone', '+2348035550103')->value('name'))->toBe('First')
        ->and(Artisan::call('warden:member', ['phone' => 'abc', 'name' => 'Bad']))->toBe(1)
        ->and(Artisan::call('warden:member', ['phone' => '08035550104', 'name' => 'Short', '--password' => 'short']))->toBe(1)
        ->and(DB::table('users')->where('kind', 'member')->count())->toBe(1);
});

it('warden:grant gives a role to a member, warden:grants lists it, and a repeat changes nothing', function () {
    Artisan::call('warden:member', ['phone' => '08035550105', 'name' => 'Staff', '--password' => 'a-long-password']);

    expect(Artisan::call('warden:grant', ['phone' => '08035550105', 'role' => 'origin', '--scope' => 'loc:o']))->toBe(0)
        ->and(Artisan::call('warden:grant', ['phone' => '08035550105', 'role' => 'origin', '--scope' => 'loc:o']))->toBe(0)
        ->and(Artisan::call('warden:grant', ['phone' => '08035550105', 'role' => 'resolver']))->toBe(0)
        ->and(DB::table('wk_grants')->count())->toBe(2);

    Artisan::call('warden:grants');
    expect(Artisan::output())->toContain('Staff')->toContain('+2348035550105')->toContain('origin')->toContain('loc:o')->toContain('resolver');
});

it('warden:grant refuses an unknown member, a role that is not a grant, and a wrong scope', function () {
    Artisan::call('warden:member', ['phone' => '08035550106', 'name' => 'Staff', '--password' => 'a-long-password']);

    expect(Artisan::call('warden:grant', ['phone' => '08039999999', 'role' => 'resolver']))->toBe(1)
        ->and(Artisan::call('warden:grant', ['phone' => '08035550106', 'role' => 'buyer']))->toBe(1)
        ->and(Artisan::call('warden:grant', ['phone' => '08035550106', 'role' => 'origin']))->toBe(1)
        ->and(Artisan::call('warden:grant', ['phone' => '08035550106', 'role' => 'resolver', '--scope' => 'x']))->toBe(1)
        ->and(DB::table('wk_grants')->count())->toBe(0);
});

it('a grant scoped to one location gives the role there and nowhere else', function () {
    Artisan::call('warden:member', ['phone' => '08035550107', 'name' => 'Staff', '--password' => 'a-long-password']);
    Artisan::call('warden:grant', ['phone' => '08035550107', 'role' => 'origin', '--scope' => 'loc:A']);
    Artisan::call('warden:grant', ['phone' => '08035550107', 'role' => 'destination', '--scope' => 'loc:Z']);
    $staff = \WardenKobo\Auth\WkUser::query()->where('phone', '+2348035550107')->firstOrFail();

    $seller = PartyWorld::member('Seller');
    $carrier = PartyWorld::member('Carrier');
    $buyer = PartyWorld::member('Buyer', account: false);
    PartyWorld::link($seller, $carrier);
    $deals = [];
    foreach ([['loc:A', 'loc:B'], ['loc:B', 'loc:Z'], ['loc:B', 'loc:C']] as [$o, $d]) {
        $draft = PartyWorld::draft($seller, $carrier, $this->clock, ['origin' => $o, 'destination' => $d]);
        foreach ([['proposer', $seller], ['seller', $seller], ['carrier', $carrier], ['approver', $buyer]] as [$role, $who]) {
            app(Parties::class)->add($draft, $role, $who);
        }
        $deals[] = app(PartyGate::class)->approve($buyer, $draft, $draft->payloadHash);
    }

    expect(app(PartyGate::class)->roles($staff, $deals[0]))->toBe(['origin'])
        ->and(app(PartyGate::class)->roles($staff, $deals[1]))->toBe(['destination'])
        ->and(app(PartyGate::class)->roles($staff, $deals[2]))->toBe([]);
});

it('no web route reaches the owner commands or the Grants class', function () {
    foreach (Route::getRoutes()->getRoutes() as $route) {
        $action = json_encode($route->getAction());
        expect($action)->not->toContain('MemberCommand')->not->toContain('GrantCommand')->not->toContain('Grants');
    }
    $web = array_merge(SourceScan::files(dirname(__DIR__, 3).'/src/Http', ['php']), SourceScan::files(dirname(__DIR__, 3).'/src/Livewire', ['php']), SourceScan::files(dirname(__DIR__, 3).'/routes', ['php']));
    $hits = [];
    foreach ($web as $file) {
        if (preg_match('/\bGrants\b|wk_grants|warden:grant|warden:member/', (string) file_get_contents($file)) === 1) {
            $hits[] = $file;
        }
    }
    expect($hits)->toBe([]);
});

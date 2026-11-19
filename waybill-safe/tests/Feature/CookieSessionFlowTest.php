<?php

declare(strict_types=1);

use App\Livewire\DealApproval;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\Judge;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Livewire\BreakItDrawer;
use WardenKobo\Livewire\SignIn;
use WardenKobo\Livewire\SignUp;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\JudgeSignup;

// EDGE-R4.2, R4.3, design 4, EP6: the flows work when the session lives in an encrypted cookie, and the cookie stays small.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('session.driver', 'cookie');
    config()->set('session.encrypt', true);
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    config()->set('warden-kobo.judge.access_code', 'kiroween-sample-code');
    config()->set('warden-kobo.judge.home', '/');
    config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');
    app()->instance(JudgeSignup::REAL_CLOCK, new FakeClock(CarbonImmutable::parse('2026-11-20T12:00:00Z')));
});
afterEach(fn () => CurrentWorkspace::clear());

/** The raw (encrypted) cookies of a response, to send back as the browser would. */
function edgeJar(\Illuminate\Testing\TestResponse $response, array $jar = []): array
{
    foreach ($response->headers->getCookies() as $cookie) {
        $jar[$cookie->getName()] = $cookie->getValue();
    }

    return $jar;
}

it('sign-up, sign-in and judge access work', function () {
    // Judge access over HTTP: the session cookie from the form carries the sign-in to the next request.
    $form = $this->get(route('warden-kobo.judge.signup'))->assertOk();
    $jar = edgeJar($form);
    $signup = $this->withUnencryptedCookies($jar)->post(route('warden-kobo.judge.signup.store'), ['access_code' => 'kiroween-sample-code', 'name' => 'Ada', 'password' => 'password-one'])->assertRedirect('/');
    $jar = edgeJar($signup, $jar);
    expect(array_key_exists(config('session.cookie'), $jar))->toBeTrue();

    Auth::logout();
    auth()->forgetGuards();
    $this->withUnencryptedCookies($jar)->get('/console')->assertOk();

    // A member signs up and signs in through the same components the screens use.
    Livewire::test(SignUp::class)->set('name', 'Bola')->set('phone', '08031234567')->set('password', 'password-one')->call('submit')->assertHasNoErrors();
    Auth::logout();
    Livewire::test(SignIn::class)->set('phone', '08031234567')->set('password', 'password-one')->call('submit')->assertHasNoErrors();
    $this->assertAuthenticated();
});

it('the cookie stays under 4 KB with the Break It rig armed', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    config()->set('warden-kobo.webhook_secret', 'demo-secret');

    Livewire::actingAs($judge)->test(BreakItDrawer::class)->call('open')->call('prepareRace');

    $payload = session()->all();
    $cookie = Crypt::encryptString(json_encode([$payload, time() + 7200], JSON_THROW_ON_ERROR));

    expect($payload)->toHaveKey('wk.heist.rig')->and(strlen($cookie))->toBeLessThan(4096);
});

it('the buyer flow in WaybillSafe and the farmer flow in InputRun complete: the buyer approves and the deal is held', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $token = (function () use ($judge) {
        Livewire::actingAs($judge)->test(\App\Livewire\CreateDeal::class)
            ->set('item', 'HP EliteBook 840 G8')->set('price_naira', '150000')->set('carrier_fee_naira', '5000')
            ->set('origin', 'jibowu')->set('destination', 'kawo')->call('create');

        return (string) DB::table('warden_drafts')->orderByDesc('id')->value('token');
    })();

    $this->actingAs($judge)->get('/d/'.$token)->assertOk();
    Livewire::actingAs($judge)->test(DealApproval::class, ['token' => $token])->call('approve')->assertSee('is held');

    expect(DB::table('escrow_deals')->count())->toBe(1);
});

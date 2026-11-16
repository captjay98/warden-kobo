<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use WardenKobo\Accounts\MemberSignup;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Http\Middleware\JudgeMode;
use WardenKobo\Http\Middleware\WorkspaceFromSession;
use WardenKobo\Livewire\BreakItDrawer;
use WardenKobo\Livewire\ConnectAi;
use WardenKobo\Livewire\Console;
use WardenKobo\Members\MemberLimitException;
use WardenKobo\Members\MemberLimits;
use WardenKobo\Parties\Parties;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Tests\Support\PartyWorld;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\AccountCapReachedException;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\TooManyAttemptsException;
use WardenKobo\Workspace\Workspace;

// 16.8 (R26.4-R26.6, R26.9, design 20.9): the live workspace, judge mode, and per-member limits.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    $this->clock = new FakeClock(CarbonImmutable::parse('2026-11-20T12:00:00Z'));
    app()->instance(Engine::BASE_CLOCK, $this->clock);
});
afterEach(fn () => CurrentWorkspace::clear());

it('warden:live creates the one live workspace and is idempotent', function () {
    Artisan::call('warden:live');
    Artisan::call('warden:live');

    expect(DB::table('workspaces')->where('kind', 'live')->count())->toBe(1)
        ->and(Workspace::live()->id)->toBe((int) DB::table('workspaces')->where('kind', 'live')->value('id'));
});

it('runs the live workspace on the real clock and refuses to advance it', function () {
    $live = Workspace::live();
    DB::table('workspaces')->where('id', $live->id)->update(['clock_offset_seconds' => 7200]);

    expect($live->fresh()->clock($this->clock)->now()->equalTo($this->clock->now()))->toBeTrue()
        ->and(fn () => $live->fresh()->advance(24))->toThrow(LogicException::class);

    $judge = Workspace::create(['name' => 'judge']);
    $judge->advance(24);
    expect($judge->fresh()->clock($this->clock)->now()->equalTo($this->clock->now()->addHours(24)))->toBeTrue();
});

it('does not cap open drafts for the whole live workspace, which is per member there', function () {
    $live = Workspace::live();
    config()->set('warden-kobo.mcp.max_open_drafts', 2);
    $warden = new Warden($live->id, $this->clock);
    foreach (range(1, 4) as $i) {
        $warden->draft(['total_minor' => 1_000_000 + $i, 'item' => ['amount_minor' => 900_000], 'carrier_fee_minor' => 100_000 + $i], "p{$i}");
    }
    expect(DB::table('warden_drafts')->where('workspace_id', $live->id)->count())->toBe(4);

    // a judge sandbox still has the workspace-wide cap
    $sandbox = new Warden(Workspace::create(['name' => 'j'])->id, $this->clock);
    $sandbox->draft(['total_minor' => 1_000_001, 'item' => ['amount_minor' => 900_000], 'carrier_fee_minor' => 100_001], 'a');
    $sandbox->draft(['total_minor' => 1_000_002, 'item' => ['amount_minor' => 900_000], 'carrier_fee_minor' => 100_002], 'b');
    expect(fn () => $sandbox->draft(['total_minor' => 1_000_003, 'item' => ['amount_minor' => 900_000], 'carrier_fee_minor' => 100_003], 'c'))->toThrow(\WardenKobo\Warden\DraftLimitException::class);
});

it('caps live deals, open drafts and AI calls per member', function () {
    config()->set('warden-kobo.members.max_live_deals', 2);
    config()->set('warden-kobo.members.max_open_drafts', 2);
    config()->set('warden-kobo.members.max_ai_calls_per_hour', 3);
    $seller = PartyWorld::member('Seller');
    $carrier = PartyWorld::member('Carrier');
    PartyWorld::link($seller, $carrier);
    $parties = app(Parties::class);
    $limits = app(MemberLimits::class);

    $limits->assertCanDraft($seller);
    $limits->assertCanCreateDeal($seller);
    $drafts = [];
    foreach ([1, 2] as $i) {
        $draft = PartyWorld::draft($seller, $carrier, $this->clock);
        $parties->add($draft, 'proposer', $seller);
        $drafts[] = $draft;
    }
    expect(fn () => $limits->assertCanDraft($seller))->toThrow(MemberLimitException::class);

    // approved drafts become deals, which count as live deals; cancelling frees the draft cap
    foreach ($drafts as $draft) {
        $buyer = PartyWorld::member('B', account: false);
        $parties->add($draft, 'seller', $seller);
        $parties->add($draft, 'carrier', $carrier);
        $parties->add($draft, 'approver', $buyer);
        app(PartyGate::class)->approve($buyer, $draft, $draft->payloadHash);
    }
    $limits->assertCanDraft($seller);
    expect(fn () => $limits->assertCanCreateDeal($seller))->toThrow(MemberLimitException::class)
        ->and(fn () => $limits->assertCanCreateDeal(PartyWorld::member('Other')))->not->toThrow(MemberLimitException::class);

    RateLimiter::clear('member:ai:'.$seller->id);
    foreach (range(1, 3) as $i) {
        $limits->assertAiCall($seller);
    }
    expect(fn () => $limits->assertAiCall($seller))->toThrow(MemberLimitException::class);
    $limits->assertAiCall($carrier); // another member has their own allowance
});

it('caps member sign-ups and throttles them by IP address', function () {
    config()->set('warden-kobo.members.max_accounts', 2);
    $signup = app(MemberSignup::class);
    RateLimiter::clear('member:signup:9.9.9.9');

    $signup->register('A', '08030000001', 'password-one', '9.9.9.9');
    $signup->register('B', '08030000002', 'password-one', '9.9.9.9');
    expect(fn () => $signup->register('C', '08030000003', 'password-one', '9.9.9.9'))->toThrow(AccountCapReachedException::class);

    config()->set('warden-kobo.members.max_accounts', 200);
    RateLimiter::clear('member:signup:9.9.9.9');
    config()->set('warden-kobo.members.signups_per_hour_per_ip', 3);
    foreach (['C' => '08030000003', 'D' => '08030000004', 'E' => '08030000005'] as $name => $phone) {
        $signup->register($name, $phone, 'password-one', '9.9.9.9');
    }
    expect(fn () => $signup->register('F', '08030000006', 'password-one', '9.9.9.9'))->toThrow(TooManyAttemptsException::class)
        ->and($signup->register('F', '08030000006', 'password-one', '8.8.8.8')->name)->toBe('F');
});

it('labels the console "Judge mode"', function () {
    $ws = Workspace::create(['name' => 'judge']);
    $judge = WkUser::forceCreate(['name' => 'J', 'password' => 'x', 'kind' => 'judge', 'workspace_id' => $ws->id]);
    CurrentWorkspace::set($ws->id);

    Livewire::actingAs($judge)->test(Console::class)->assertSee('Judge mode');
});

it('R26.9: walks the judge-mode routes as judge, member, owner and guest; a judge cannot open a live deal', function () {
    $sandbox = Workspace::create(['name' => 'judge']);
    $judge = WkUser::forceCreate(['name' => 'J', 'password' => 'x', 'kind' => 'judge', 'workspace_id' => $sandbox->id]);
    $owner = WkUser::forceCreate(['name' => 'O', 'password' => 'x', 'kind' => 'owner', 'workspace_id' => Workspace::owner()->id]);
    $member = PartyWorld::member('Member');

    Route::middleware(['web', WorkspaceFromSession::class, JudgeMode::class])->get('/console-test', fn () => 'console');
    Route::middleware(['web', 'judge-mode'])->get('/console-alias', fn () => 'console');
    Route::middleware(['web', WorkspaceFromSession::class])->get('/live-deal/{ref}', function (string $ref) {
        $draft = app(Warden::class, ['workspaceId' => Workspace::live()->id, 'clock' => test()->clock])->draftByRef($ref) ?? throw new NotFoundHttpException();
        if (app(PartyGate::class)->roles(auth()->user(), $draft) === []) {
            throw new NotFoundHttpException();
        }

        return 'deal';
    });

    // judge-mode routes: every route that carries the middleware, the package's own and the test's
    $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => in_array(JudgeMode::class, $r->gatherMiddleware(), true) || in_array('judge-mode', $r->gatherMiddleware(), true));
    expect($routes->map(fn ($r) => $r->uri())->all())->toContain('api/demo/double-release', 'console-test', 'console-alias');

    foreach ($routes as $route) {
        $uri = '/'.$route->uri();
        $call = fn (?WkUser $as) => ($as === null ? $this : $this->actingAs($as))->call($route->methods()[0], $uri);
        expect($call($member)->getStatusCode())->toBe(404, "member on {$uri}")
            ->and($call($judge)->getStatusCode())->not->toBe(404, "judge on {$uri}")
            ->and($call($owner)->getStatusCode())->not->toBe(404, "owner on {$uri}");
        $this->app['auth']->forgetGuards();
        expect($this->call($route->methods()[0], $uri)->getStatusCode())->toBeIn([302, 401], "guest on {$uri}");
    }

    // a deal in the live workspace
    $carrier = PartyWorld::member('Carrier');
    PartyWorld::link($member, $carrier);
    $draft = PartyWorld::draft($member, $carrier, $this->clock);
    app(Parties::class)->add($draft, 'proposer', $member);
    $outsider = PartyWorld::member('Outsider');
    expect($this->actingAs($member)->get("/live-deal/{$draft->ref}")->getStatusCode())->toBe(200)
        ->and($this->actingAs($outsider)->get("/live-deal/{$draft->ref}")->getStatusCode())->toBe(404)
        ->and($this->actingAs($judge)->get("/live-deal/{$draft->ref}")->getStatusCode())->toBe(404);
});

it('R26.9: a member cannot use the console, Break It or the connect-your-own-AI drawer', function () {
    $member = PartyWorld::member('Member');
    CurrentWorkspace::set(Workspace::live()->id);

    foreach ([Console::class, BreakItDrawer::class, ConnectAi::class] as $component) {
        Livewire::actingAs($member)->test($component)->assertStatus(404);
    }
});

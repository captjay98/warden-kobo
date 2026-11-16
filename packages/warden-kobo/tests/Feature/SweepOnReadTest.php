<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use WardenKobo\Accounts\MemberPayoutAccountResolver;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\DeadlineSweeper;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\IllegalTransitionException;
use WardenKobo\Http\Middleware\SweepOnRead;
use WardenKobo\Parties\Parties;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Parties\VisibleDeals;
use WardenKobo\Tests\Support\PartyWorld;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

// 16B.1, 16B.2 (R27, R9.2, design 7): deadlines are applied on read and by an hourly sweep, never by a minute job.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    $this->clock = new FakeClock(CarbonImmutable::parse('2026-11-20T12:00:00Z'));
    app()->instance(Engine::BASE_CLOCK, $this->clock);
    app()->bind(PayoutAccountResolver::class, fn () => new MemberPayoutAccountResolver());
});

/** A funded live deal whose parties are real members, plus a second one the outsider cannot see. */
function wkSweepMembers(): array
{
    $seller = PartyWorld::member('S');
    $carrier = PartyWorld::member('C');
    $buyer = PartyWorld::member('B');
    PartyWorld::link($seller, $carrier);
    $draft = PartyWorld::draft($seller, $carrier, test()->clock);
    $parties = app(Parties::class);
    foreach ([['proposer', $seller], ['seller', $seller], ['carrier', $carrier], ['approver', $buyer], ['buyer', $buyer]] as [$role, $user]) {
        $parties->add($draft, $role, $user);
    }
    $deal = app(PartyGate::class)->approve($buyer, $draft, $draft->payloadHash);

    return ['seller' => $seller, 'carrier' => $carrier, 'buyer' => $buyer, 'deal' => $deal, 'outsider' => PartyWorld::member('O')];
}

function wkDealState(int $id): string
{
    return (string) DB::table('escrow_deals')->where('id', $id)->value('state');
}

it('lists only the due deals the member may see', function () {
    $w = wkSweepMembers();
    $clock = Workspace::live()->clock($this->clock);

    expect(VisibleDeals::dueIds($w['buyer'], $clock))->toBe([]);

    $this->clock->advanceSeconds(24 * 3600);
    $clock = Workspace::live()->clock($this->clock);

    expect(VisibleDeals::dueIds($w['buyer'], $clock))->toBe([$w['deal']->id])
        ->and(VisibleDeals::dueIds($w['outsider'], $clock))->toBe([]);
});

it('sweepDeals acts only on the listed ids and at most the limit, and a repeat acts on nothing', function () {
    $w = wkSweepMembers();
    $this->clock->advanceSeconds(24 * 3600);
    $sweeper = new DeadlineSweeper($this->clock, new MemberPayoutAccountResolver());
    $live = Workspace::live();

    expect($sweeper->sweepDeals($live, [], 50))->toBe(0)
        ->and(wkDealState($w['deal']->id))->toBe('funded')
        ->and($sweeper->sweepDeals($live, [$w['deal']->id], 0))->toBe(0)
        ->and(wkDealState($w['deal']->id))->toBe('funded')
        ->and($sweeper->sweepDeals($live, [$w['deal']->id], 50))->toBe(1)
        ->and(wkDealState($w['deal']->id))->toBe('expired_refunded')
        ->and($sweeper->sweepDeals($live, [$w['deal']->id], 50))->toBe(0);
});

it('leaves deals beyond 50 for the next request', function () {
    $sweeper = new DeadlineSweeper($this->clock, new MemberPayoutAccountResolver());
    $ids = [];
    for ($i = 0; $i < 3; $i++) {
        $ids[] = wkSweepMembers()['deal']->id;
    }
    $this->clock->advanceSeconds(24 * 3600);

    expect($sweeper->sweepDeals(Workspace::live(), $ids, 2))->toBe(2)
        ->and(DB::table('escrow_deals')->where('state', 'funded')->count())->toBe(1)
        ->and($sweeper->sweepDeals(Workspace::live(), $ids, 2))->toBe(1);
});

it('applies the due deadline when a member views the deal through the middleware', function () {
    $w = wkSweepMembers();
    $this->clock->advanceSeconds(24 * 3600);
    $request = Request::create('/x');
    $request->setUserResolver(fn () => $w['buyer']);

    app(SweepOnRead::class)->handle($request, fn () => response('ok'));

    expect(wkDealState($w['deal']->id))->toBe('expired_refunded');
});

it('does nothing for a guest and for a member with nothing due', function () {
    $w = wkSweepMembers();
    $before = DB::table('escrow_events')->count();

    app(SweepOnRead::class)->handle(Request::create('/x'), fn () => response('ok'));
    $request = Request::create('/x');
    $request->setUserResolver(fn () => $w['buyer']);
    app(SweepOnRead::class)->handle($request, fn () => response('ok'));

    expect(DB::table('escrow_events')->count())->toBe($before);
});

it('meets a person\'s event with the deadline outcome when the deadline has already passed (R27.2)', function () {
    $w = wkSweepMembers();
    $this->clock->advanceSeconds(24 * 3600 + 1);

    expect(fn () => app(PartyGate::class)->apply($w['seller'], $w['deal'], EscrowEvent::Dispatch, 'k-late'))->toThrow(IllegalTransitionException::class)
        ->and(wkDealState($w['deal']->id))->toBe('expired_refunded');
});

it('delivers the arrival SMS on a read after 60 seconds', function () {
    $w = wkSweepMembers();
    app(PartyGate::class)->apply($w['seller'], $w['deal'], EscrowEvent::Dispatch, 'k1');
    app(PartyGate::class)->apply($w['carrier'], $w['deal'], EscrowEvent::Arrive, 'k2');
    expect(DB::table('sms_messages')->whereNull('delivered_at')->count())->toBeGreaterThan(0);

    $this->clock->advanceSeconds(61);
    $request = Request::create('/x');
    $request->setUserResolver(fn () => $w['buyer']);
    app(SweepOnRead::class)->handle($request, fn () => response('ok'));

    expect(DB::table('sms_messages')->whereNull('delivered_at')->count())->toBe(0);
});

it('schedules warden:sweep hourly and nothing more often (R27.3)', function () {
    $events = collect(app(Schedule::class)->events());
    $sweep = $events->first(fn (Event $e) => str_contains((string) $e->command, 'warden:sweep'));

    expect($sweep)->not->toBeNull()
        ->and($sweep->expression)->toBe('0 * * * *')
        ->and(wkMoreOftenThanHourly($events->all()))->toBe([]);
});

/**
 * Schedule entries that can fire more than once an hour: the minute field is not one plain number (`*`, a step, a list or
 * a range), or a sub-minute repeat is set.
 *
 * @param  list<Event>  $events
 * @return list<string>
 */
function wkMoreOftenThanHourly(array $events): array
{
    $bad = [];
    foreach ($events as $event) {
        $minute = explode(' ', trim($event->expression))[0];
        if (! ctype_digit($minute) || ($event->repeatSeconds ?? null) !== null) {
            $bad[] = $event->expression.' '.$event->command;
        }
    }

    return $bad;
}

it('flags a schedule entry that runs more often than hourly (self-check)', function () {
    $schedule = new Schedule();
    $schedule->command('a')->everyFiveMinutes();
    $schedule->command('b')->everyMinute();
    $schedule->command('c')->hourlyAt([0, 30]);
    $schedule->command('d')->hourly();
    $schedule->command('e')->daily();

    expect(wkMoreOftenThanHourly($schedule->events()))->toHaveCount(3);
});

it('lints GET routes that show a deal and lack the middleware', function () {
    Route::middleware(SweepOnRead::class)->get('/lint-ok', fn () => 'ok')->name('lintdeal.ok');
    Route::get('/lint-bad', fn () => 'no')->name('lintdeal.bad');
    Route::post('/lint-post', fn () => 'no')->name('lintdeal.post');
    app('router')->getRoutes()->refreshNameLookups();

    expect(\WardenKobo\Testing\PartyRouteMatrix::routesWithoutSweep(['lintdeal.']))->toBe(['lintdeal.bad']);
});

it('writes the expiry notices with the transition and delivers them on the next sweep (R27.5)', function () {
    $w = wkSweepMembers();
    $this->clock->advanceSeconds(24 * 3600);
    $sweeper = new DeadlineSweeper($this->clock, new MemberPayoutAccountResolver());

    $sweeper->sweep();

    $notices = DB::table('sms_messages')->where('kind', 'deadline')->get(['to_user_id', 'delivered_at']);
    expect(wkDealState($w['deal']->id))->toBe('expired_refunded')
        ->and($notices->pluck('to_user_id')->map(fn ($id) => (int) $id)->sort()->values()->all())
        ->toBe(collect([$w['seller']->id, $w['carrier']->id, $w['buyer']->id])->map(fn ($id) => (int) $id)->sort()->values()->all())
        ->and($notices->whereNotNull('delivered_at')->count())->toBe(0);

    $this->clock->advanceSeconds(3600);
    $sweeper->sweep();

    expect(DB::table('sms_messages')->where('kind', 'deadline')->whereNull('delivered_at')->count())->toBe(0);
});

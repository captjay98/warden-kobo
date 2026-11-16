<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\TransitionTable;
use WardenKobo\Escrow\UnauthorizedActorException;
use WardenKobo\Models\DealRecord;
use WardenKobo\Models\DraftRecord;
use WardenKobo\Parties\Grants;
use WardenKobo\Parties\Parties;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Parties\VisibleDeals;
use WardenKobo\Tests\Support\Gen;
use WardenKobo\Tests\Support\PartyWorld;
use WardenKobo\Warden\Draft;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

// 16.4 (R22.2-R22.4, R22.9-R22.11, design 20.4): membership decides the role; nothing the client sends does. P10.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    $this->clock = new FakeClock(CarbonImmutable::parse('2026-11-20T12:00:00Z'));
    app()->instance(Engine::BASE_CLOCK, $this->clock);
    app()->bind(\WardenKobo\Warden\PayoutAccountResolver::class, fn () => new \WardenKobo\Accounts\MemberPayoutAccountResolver());
    $this->gate = app(PartyGate::class);
    $this->parties = app(Parties::class);
    $this->grants = app(Grants::class);
});

/** @return array{seller:WkUser, carrier:WkUser, buyer:WkUser, outsider:WkUser, draft:Draft} an open draft with its parties */
function wkPartyWorld(bool $buyerRow = true): array
{
    $seller = PartyWorld::member('S');
    $carrier = PartyWorld::member('C');
    $buyer = PartyWorld::member('B', account: false);
    PartyWorld::link($seller, $carrier);
    $draft = PartyWorld::draft($seller, $carrier, test()->clock);
    $parties = app(Parties::class);
    $parties->add($draft, 'proposer', $seller);
    $parties->add($draft, 'seller', $seller);
    $parties->add($draft, 'carrier', $carrier);
    $parties->add($draft, 'approver', $buyer);
    if ($buyerRow) {
        $parties->add($draft, 'buyer', $buyer);
    }

    return ['seller' => $seller, 'carrier' => $carrier, 'buyer' => $buyer, 'outsider' => PartyWorld::member('O'), 'draft' => $draft];
}

function wkFund(array $w): Deal
{
    return app(PartyGate::class)->approve($w['buyer'], $w['draft'], $w['draft']->payloadHash);
}

function wkPartyCounts(): array
{
    return [DB::table('kobo_entries')->count(), DB::table('kobo_postings')->count(), DB::table('escrow_events')->count(), (string) DB::table('escrow_deals')->orderBy('id')->pluck('state')->implode(',')];
}

it('lists a member\'s roles on a draft and on its deal from the party rows', function () {
    $w = wkPartyWorld();
    $deal = wkFund($w);

    expect($this->gate->roles($w['seller'], $w['draft']))->toEqualCanonicalizing(['proposer', 'seller'])
        ->and($this->gate->roles($w['buyer'], $deal))->toEqualCanonicalizing(['approver', 'buyer'])
        ->and($this->gate->roles($w['carrier'], $deal))->toBe(['carrier'])
        ->and($this->gate->roles($w['outsider'], $deal))->toBe([]);
});

it('adds grant roles: origin and destination by the deal\'s location, resolver by an unscoped grant, only once there is a deal', function () {
    $w = wkPartyWorld();
    $origin = PartyWorld::member('Origin');
    $otherPlace = PartyWorld::member('Elsewhere');
    $resolver = PartyWorld::member('Resolver');
    $this->grants->grant($origin, 'origin', 'loc:o');
    $this->grants->grant($otherPlace, 'origin', 'loc:zzz');
    $this->grants->grant($resolver, 'resolver');

    expect($this->gate->roles($resolver, $w['draft']))->toBe([]);
    $deal = wkFund($w);

    expect($this->gate->roles($origin, $deal))->toBe(['origin'])
        ->and($this->gate->roles($otherPlace, $deal))->toBe([])
        ->and($this->gate->roles($resolver, $deal))->toBe(['resolver']);
});

it('answers "not found" for a non-party and writes nothing', function () {
    $w = wkPartyWorld();
    $deal = wkFund($w);
    $before = wkPartyCounts();

    expect(fn () => $this->gate->apply($w['outsider'], $deal, EscrowEvent::Dispatch, 'k1'))->toThrow(NotFoundHttpException::class)
        ->and(fn () => $this->gate->approve($w['outsider'], $w['draft'], $w['draft']->payloadHash))->toThrow(NotFoundHttpException::class)
        ->and(wkPartyCounts())->toBe($before);
});

it('refuses a party whose role the table does not allow, with UnauthorizedActorException, and writes nothing', function () {
    $w = wkPartyWorld();
    $deal = wkFund($w);
    $before = wkPartyCounts();

    expect(fn () => $this->gate->apply($w['buyer'], $deal, EscrowEvent::Dispatch, 'k1'))->toThrow(UnauthorizedActorException::class)
        ->and(fn () => $this->gate->apply($w['carrier'], $deal, EscrowEvent::Dispatch, 'k2'))->toThrow(UnauthorizedActorException::class)
        ->and(wkPartyCounts())->toBe($before);
});

it('applies an allowed event as the member\'s real role and records the member on the event row', function () {
    $w = wkPartyWorld();
    $deal = wkFund($w);

    $this->gate->apply($w['seller'], $deal, EscrowEvent::Dispatch, 'k1');
    $this->gate->apply($w['carrier'], $deal, EscrowEvent::Arrive, 'k2');

    $rows = DB::table('escrow_events')->where('deal_id', $deal->id)->orderBy('id')->get(['event', 'actor_role', 'actor_user_id']);
    expect($rows->map(fn ($r) => [$r->event, $r->actor_role, (int) $r->actor_user_id])->all())
        ->toBe([['dispatch', 'seller', $w['seller']->id], ['arrive', 'carrier', $w['carrier']->id]]);
});

it('ignores a role the client sends in a field, a header or a Livewire-style property', function () {
    $w = wkPartyWorld();
    $deal = wkFund($w);
    request()->merge(['role' => 'seller', 'actor_role' => 'seller']);
    request()->headers->set('X-Role', 'seller');
    $before = wkPartyCounts();

    expect(fn () => $this->gate->apply($w['buyer'], $deal, EscrowEvent::Dispatch, 'k1', ['role' => 'seller', 'actor_role' => 'seller']))->toThrow(UnauthorizedActorException::class)
        ->and(wkPartyCounts())->toBe($before);
});

it('approves only for the approver, and records the member as the approver', function () {
    $w = wkPartyWorld();

    expect(fn () => $this->gate->approve($w['seller'], $w['draft'], $w['draft']->payloadHash))->toThrow(UnauthorizedActorException::class)
        ->and(DB::table('warden_approvals')->count())->toBe(0);

    $deal = $this->gate->approve($w['buyer'], $w['draft'], $w['draft']->payloadHash);
    expect(DB::table('warden_approvals')->where('draft_id', $w['draft']->id)->value('approver_ref'))->toBe("user:{$w['buyer']->id}")
        ->and($deal->draftId)->toBe($w['draft']->id);
});

it('cancels a draft for its proposer or approver only', function () {
    $w = wkPartyWorld();

    expect(fn () => $this->gate->cancelDraft($w['carrier'], $w['draft'], 'c1'))->toThrow(UnauthorizedActorException::class)
        ->and(fn () => $this->gate->cancelDraft($w['outsider'], $w['draft'], 'c2'))->toThrow(NotFoundHttpException::class);

    $this->gate->cancelDraft($w['seller'], $w['draft'], 'c3');
    $row = DB::table('escrow_events')->where('draft_id', $w['draft']->id)->first();
    expect($row->event)->toBe('reject_draft')->and($row->actor_role)->toBe('proposer')->and((int) $row->actor_user_id)->toBe($w['seller']->id);
});

it('issues codes to the buyer only and takes a code only from the carrier', function () {
    $w = wkPartyWorld();
    $deal = wkFund($w);
    $this->gate->apply($w['seller'], $deal, EscrowEvent::Dispatch, 'k1');
    $this->gate->apply($w['carrier'], $deal, EscrowEvent::Arrive, 'k2');

    expect(fn () => $this->gate->issueCodes($w['carrier'], $deal))->toThrow(UnauthorizedActorException::class)
        ->and(fn () => $this->gate->issueCodes($w['outsider'], $deal))->toThrow(NotFoundHttpException::class);
    $codes = $this->gate->issueCodes($w['buyer'], $deal);

    expect(fn () => $this->gate->enterCode($w['buyer'], $deal, $codes['release'], 'e1'))->toThrow(UnauthorizedActorException::class)
        ->and(fn () => $this->gate->enterCode($w['outsider'], $deal, $codes['release'], 'e2'))->toThrow(NotFoundHttpException::class);
    $this->gate->enterCode($w['carrier'], $deal, $codes['release'], 'e3');

    $last = DB::table('escrow_events')->where('deal_id', $deal->id)->orderByDesc('id')->first();
    expect($last->event)->toBe('release')->and((int) $last->actor_user_id)->toBe($w['carrier']->id);
});

it('lets a judge act as every role in its own sandbox workspace, and gives it none in the live one', function () {
    $sandbox = Workspace::create(['name' => 'judge ws']);
    $judge = WkUser::forceCreate(['name' => 'J', 'password' => 'x', 'kind' => 'judge', 'workspace_id' => $sandbox->id]);
    $warden = new Warden($sandbox->id, $this->clock);
    $draft = $warden->draft(['total_minor' => 1_000_000, 'item' => ['amount_minor' => 900_000], 'carrier_fee_minor' => 100_000, 'parties' => ['seller' => 's', 'carrier' => 'c', 'approver' => 'a']], 'p');

    expect($this->gate->roles($judge, $draft))->toEqualCanonicalizing(['proposer', 'approver', 'buyer', 'seller', 'carrier', 'origin', 'destination', 'resolver']);
    $deal = $this->gate->approve($judge, $draft, $draft->payloadHash);
    $this->gate->apply($judge, $deal, EscrowEvent::Dispatch, 'j1');
    expect((int) DB::table('escrow_events')->where('deal_id', $deal->id)->value('actor_user_id'))->toBe($judge->id);

    $w = wkPartyWorld();
    $liveDeal = wkFund($w);
    expect($this->gate->roles($judge, $liveDeal))->toBe([])
        ->and(fn () => $this->gate->apply($judge, $liveDeal, EscrowEvent::Dispatch, 'j2'))->toThrow(NotFoundHttpException::class);
});

it('scopes DraftRecord and DealRecord to the member\'s own deals, and to nothing when nobody is signed in', function () {
    $w = wkPartyWorld();
    $deal = wkFund($w);
    $other = wkPartyWorld();
    CurrentWorkspace::set(Workspace::live()->id);

    $this->actingAs($w['buyer']);
    expect(DraftRecord::query()->pluck('id')->all())->toBe([$w['draft']->id])
        ->and(DealRecord::query()->pluck('id')->all())->toBe([$deal->id]);

    $this->actingAs($w['outsider']);
    expect(DraftRecord::query()->count())->toBe(0)->and(DealRecord::query()->count())->toBe(0);

    auth()->logout();
    expect(DraftRecord::query()->count())->toBe(0)->and(DealRecord::query()->count())->toBe(0);

    $origin = PartyWorld::member('Origin');
    $this->grants->grant($origin, 'origin', 'loc:o');
    $this->actingAs($origin);
    expect(DealRecord::query()->pluck('id')->all())->toBe([$deal->id]);
    CurrentWorkspace::clear();
});

it('gives raw queries the same visibility through VisibleDeals', function () {
    $w = wkPartyWorld();
    wkPartyWorld();

    $ids = fn (WkUser $u) => VisibleDeals::constrain(DB::table('warden_drafts as d')->where('d.workspace_id', Workspace::live()->id), $u, 'd.id')->pluck('d.id')->map(fn ($i) => (int) $i)->all();

    expect($ids($w['seller']))->toBe([$w['draft']->id])->and($ids($w['outsider']))->toBe([]);
});

it('P10: over generated memberships, only an allowed role succeeds, a non-party gets "not found", and refusals change nothing', function () {
    $gen = Gen::fromEnv();
    $pool = [];
    foreach (range(1, 6) as $i) {
        $pool[] = PartyWorld::member("M{$i}");
    }
    $this->grants->grant($pool[5], 'resolver');
    $this->grants->grant($pool[4], 'origin', 'loc:o');
    $successes = 0;
    $refused = ['not_found' => 0, 'unauthorized' => 0];

    for ($trial = 0; $trial < 6; $trial++) {
        $idx = [0, 1, 2, 3];
        shuffle($idx);
        [$s, $c, $a] = [$pool[$idx[0]], $pool[$idx[1]], $pool[$idx[2]]];
        PartyWorld::link($s, $c);
        $draft = PartyWorld::draft($s, $c, $this->clock);
        $this->parties->add($draft, 'proposer', $s);
        $this->parties->add($draft, 'seller', $s);
        $this->parties->add($draft, 'carrier', $c);
        $this->parties->add($draft, 'approver', $a);
        if ($gen->bool()) {
            $this->parties->add($draft, 'buyer', $a);
        }
        $deal = $this->gate->approve($a, $draft, $draft->payloadHash);

        for ($step = 0; $step < 14; $step++) {
            // half the steps use an event the state machine allows from the deal's current state, so the run is not all refusals
            $state = \WardenKobo\Escrow\DealState::from((string) DB::table('escrow_deals')->where('id', $deal->id)->value('state'));
            $legal = array_values(array_filter(array_map(fn (EscrowEvent $e): string => $e->value, TransitionTable::eventsFrom($state)), fn (string $e): bool => $e !== 'resolve'));
            $event = EscrowEvent::from($gen->bool() && $legal !== [] ? $gen->pick($legal) : $gen->pick(['dispatch', 'arrive', 'cancel', 'dispute', 'release', 'reject_parcel', 'return_logged', 'seller_confirm', 'seller_contest', 'resolve', 'approve', 'payment_blocked', 'dispatch_expired']));
            $actors = array_values(array_filter($pool, fn (WkUser $m): bool => array_intersect(TransitionTable::actorsFor($event), $this->gate->roles($m, $deal)) !== []));
            $member = $gen->bool() && $actors !== [] ? $actors[$gen->int(0, count($actors) - 1)] : $pool[$gen->int(0, 5)];
            $roles = $this->gate->roles($member, $deal);
            $allowed = array_intersect(TransitionTable::actorsFor($event), $roles);
            $before = wkPartyCounts();
            $note = "seed {$gen->seed}, trial {$trial}, step {$step}, {$event->value}, member {$member->id}";

            try {
                $this->gate->apply($member, $deal, $event, "p10:{$trial}:{$step}");
                $successes++;
                expect($allowed)->not->toBe([], $note);
            } catch (NotFoundHttpException) {
                expect($roles)->toBe([], $note)->and(wkPartyCounts())->toBe($before, $note);
                $refused['not_found']++;
            } catch (UnauthorizedActorException) {
                expect($roles)->not->toBe([], $note)->and($allowed)->toBe([], $note)->and(wkPartyCounts())->toBe($before, $note);
                $refused['unauthorized']++;
            } catch (Throwable) {
                // allowed by role; refused by the state machine or the money checks: also changes nothing
                expect($allowed)->not->toBe([], $note)->and(wkPartyCounts())->toBe($before, $note);
            }
        }
    }
    expect($successes)->toBeGreaterThan(0, "seed {$gen->seed}")->and($refused['not_found'])->toBeGreaterThan(0, "seed {$gen->seed}")->and($refused['unauthorized'])->toBeGreaterThan(0, "seed {$gen->seed}");
});

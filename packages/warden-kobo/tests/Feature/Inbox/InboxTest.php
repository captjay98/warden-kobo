<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use WardenKobo\Accounts\MemberPayoutAccountResolver;
use WardenKobo\Accounts\MemberSignup;
use WardenKobo\Accounts\PayoutAccountStore;
use WardenKobo\Accounts\PhoneVerification;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\DeadlineSweeper;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Inbox\Inbox;
use WardenKobo\Inbox\Notifier;
use WardenKobo\Parties\Grants;
use WardenKobo\Parties\Parties;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Tests\Support\PartyWorld;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Warden\WardenTamperException;
use WardenKobo\Workspace\Engine;

// 16.6 (R24, design 20.6): notices are written with the change, delivered by the 60-second rule or on opening, and read by their owner only.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    $this->clock = new FakeClock(CarbonImmutable::parse('2026-11-20T12:00:00Z'));
    app()->instance(Engine::BASE_CLOCK, $this->clock);
    app()->bind(PayoutAccountResolver::class, fn () => new MemberPayoutAccountResolver());
    $this->notifier = app(Notifier::class);
    $this->inbox = app(Inbox::class);
    $this->gate = app(PartyGate::class);
});

/** A funded deal with named members, plus a resolver. */
function wkInboxDeal(): array
{
    $clock = test()->clock;
    $seller = PartyWorld::member('Seller');
    $carrier = PartyWorld::member('Carrier');
    $buyer = PartyWorld::member('Buyer', account: false);
    $resolver = PartyWorld::member('Resolver');
    app(Grants::class)->grant($resolver, 'resolver');
    PartyWorld::link($seller, $carrier);
    $draft = PartyWorld::draft($seller, $carrier, $clock);
    $parties = app(Parties::class);
    foreach ([['proposer', $seller], ['seller', $seller], ['carrier', $carrier], ['approver', $buyer], ['buyer', $buyer]] as [$role, $who]) {
        $parties->add($draft, $role, $who);
    }
    $deal = app(PartyGate::class)->approve($buyer, $draft, $draft->payloadHash);

    return compact('seller', 'carrier', 'buyer', 'resolver', 'draft', 'deal');
}

function wkNotices(WkUser $u, ?string $kind = null): array
{
    $q = DB::table('sms_messages')->where('to_user_id', $u->id)->orderBy('id');

    return ($kind === null ? $q : $q->where('kind', $kind))->pluck('body')->all();
}

it('renders from the app\'s inbox key first, then the package default, and writes in the caller\'s transaction', function () {
    $u = PartyWorld::member();
    Lang::addLines(['inbox.custom_note' => 'Hello :name from the app'], 'en');

    $this->notifier->to($u, 'notice', 'custom_note', ['name' => 'Ada']);
    $this->notifier->to($u, 'invite', 'carrier_invite', ['from' => 'Someone']);
    expect(wkNotices($u))->toBe(['Hello Ada from the app', 'Someone added you as a carrier contact. Open your inbox to accept or decline. Simulated SMS: no real message is sent.']);

    try {
        DB::transaction(function () use ($u) {
            $this->notifier->to($u, 'notice', 'custom_note', ['name' => 'Rolled back']);
            throw new RuntimeException('the state change failed');
        });
    } catch (RuntimeException) {
    }
    expect(DB::table('sms_messages')->where('to_user_id', $u->id)->count())->toBe(2);
});

it('delivers otp and invite at once, and holds a notice until the 60-second rule or an inbox open', function () {
    $u = PartyWorld::member();
    $this->notifier->to($u, 'invite', 'carrier_invite', ['from' => 'X']);
    $this->notifier->to($u, 'deadline', 'deadline_dispatch_expired', ['ref' => 'REF1']);

    expect(DB::table('sms_messages')->where('to_user_id', $u->id)->whereNotNull('delivered_at')->pluck('kind')->all())->toBe(['invite']);

    $this->clock->advanceSeconds(60);
    expect(app(\WardenKobo\Escrow\SimulatedSmsGateway::class, ['workspaceId' => $u->workspace_id, 'clock' => $this->clock])->deliverDue())->toBe(1);
    $row = DB::table('sms_messages')->where('to_user_id', $u->id)->where('kind', 'deadline')->first();
    expect(CarbonImmutable::parse($row->delivered_at)->equalTo(CarbonImmutable::parse($row->queued_at)->addSeconds(60)))->toBeTrue();
});

it('lists only the member\'s own messages, newest first, 50 a page, with an unread count that clears on opening', function () {
    $a = PartyWorld::member('A');
    $b = PartyWorld::member('B');
    foreach (range(1, 120) as $i) {
        $this->notifier->to($a, 'invite', 'carrier_invite', ['from' => "n{$i}"]);
    }
    $this->notifier->to($b, 'invite', 'carrier_invite', ['from' => 'bee']);

    expect($this->inbox->unreadCount($a))->toBe(120)->and($this->inbox->unreadCount($b))->toBe(1);

    $page1 = $this->inbox->for($a, 1);
    $page3 = $this->inbox->for($a, 3);
    expect($page1['messages'])->toHaveCount(50)->and($page1['has_more'])->toBeTrue()
        ->and($page1['messages'][0]->body)->toContain('n120')->and($page1['messages'][49]->body)->toContain('n71')
        ->and($page1['messages'][0]->unread)->toBeTrue()
        ->and($page3['messages'])->toHaveCount(20)->and($page3['has_more'])->toBeFalse()
        ->and(collect($page1['messages'])->pluck('body')->implode(' '))->not->toContain('bee')
        ->and($this->inbox->unreadCount($a))->toBe(0)->and($this->inbox->unreadCount($b))->toBe(1);
});

it('takes the digits out of a verification message once the code is used or has expired', function () {
    $user = app(MemberSignup::class)->register('Ada', '08031230099', 'password-one');
    preg_match('/\b(\d{6})\b/', (string) DB::table('sms_messages')->where('to_user_id', $user->id)->value('body'), $m);

    $open = $this->inbox->for($user)['messages'][0]->body;
    expect($open)->toContain($m[1]);

    $this->clock->advanceSeconds(11 * 60);
    $closed = $this->inbox->for($user)['messages'][0]->body;
    expect($closed)->not->toContain($m[1])->toContain(PhoneVerification::SPENT_MASK);
});

it('refuses any parameter that looks like a code in a message that is not a verification', function () {
    $u = PartyWorld::member();

    expect(fn () => $this->notifier->to($u, 'arrival', 'arrived', ['ref' => 'R', 'release_code' => '1234']))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $this->notifier->to($u, 'arrival', 'arrived', ['pin' => '1234']))->toThrow(InvalidArgumentException::class);
});

it('tells the buyer when the parcel arrives, with no code, and starts the pickup clock when the buyer opens the inbox', function () {
    $w = wkInboxDeal();
    $this->gate->apply($w['seller'], $w['deal'], EscrowEvent::Dispatch, 'k1');
    $this->gate->apply($w['carrier'], $w['deal'], EscrowEvent::Arrive, 'k2');

    expect(wkNotices($w['buyer'], 'arrival'))->toHaveCount(1)->and(wkNotices($w['seller'], 'arrival'))->toBe([])
        ->and(DB::table('escrow_deals')->where('id', $w['deal']->id)->value('sms_queued_at'))->not->toBeNull()
        ->and(DB::table('escrow_deals')->where('id', $w['deal']->id)->value('sms_delivered_at'))->toBeNull()
        ->and($this->inbox->unreadCount($w['buyer']))->toBe(0);

    $this->clock->advanceSeconds(20);
    $this->inbox->for($w['buyer']);
    $deal = DB::table('escrow_deals')->where('id', $w['deal']->id)->first();
    expect($deal->sms_delivered_at)->not->toBeNull()->and($deal->deadline_kind)->toBe('pickup')
        ->and(CarbonImmutable::parse($deal->deadline_at)->equalTo(CarbonImmutable::parse($deal->sms_delivered_at)->addHours(48)))->toBeTrue();

    $codes = $this->gate->issueCodes($w['buyer'], $w['deal']);
    $all = json_encode(DB::table('sms_messages')->pluck('body'));
    expect($all)->not->toContain($codes['release'])->not->toContain($codes['reject'])->toContain('codes are on the deal page');
});

it('notifies every party when a deadline moves the deal', function () {
    $w = wkInboxDeal();
    $this->clock->advanceHours(25);

    (new DeadlineSweeper($this->clock, new MemberPayoutAccountResolver()))->sweep();

    expect(DB::table('escrow_deals')->where('id', $w['deal']->id)->value('state'))->toBe('expired_refunded');
    foreach (['seller', 'carrier', 'buyer'] as $who) {
        expect(wkNotices($w[$who], 'deadline'))->toHaveCount(1, $who);
    }
    expect(wkNotices($w['resolver']))->toBe([]);
});

it('notifies every party and the resolvers when a payment is blocked, a dispute is opened and it is resolved', function () {
    $w = wkInboxDeal();
    $this->gate->apply($w['seller'], $w['deal'], EscrowEvent::Dispatch, 'k1');
    $this->gate->apply($w['carrier'], $w['deal'], EscrowEvent::Arrive, 'k2');
    app(PayoutAccountStore::class)->save($w['seller'], '058', '9999999990'); // the account changes after approval

    expect(fn () => $this->gate->apply($w['carrier'], $w['deal'], EscrowEvent::Release, 'k3'))->toThrow(WardenTamperException::class);
    foreach (['seller', 'carrier', 'buyer', 'resolver'] as $who) {
        expect(wkNotices($w[$who], 'blocked'))->toHaveCount(1, $who);
    }

    $this->gate->apply($w['resolver'], $w['deal'], EscrowEvent::Resolve, 'k4', ['buyer' => 1_000_000, 'seller' => 14_000_000, 'carrier' => 500_000, 'platform' => 0, 'confirm_new_account' => ['seller']]);
    foreach (['seller', 'carrier', 'buyer'] as $who) {
        expect(wkNotices($w[$who], 'dispute'))->toHaveCount(1, $who);
    }
});

it('notifies every party and the resolvers when a buyer opens a dispute', function () {
    $w = wkInboxDeal();
    $this->gate->apply($w['seller'], $w['deal'], EscrowEvent::Dispatch, 'k1');
    $this->gate->apply($w['carrier'], $w['deal'], EscrowEvent::Arrive, 'k2');

    $this->gate->apply($w['buyer'], $w['deal'], EscrowEvent::Dispute, 'k3');

    foreach (['seller', 'carrier', 'buyer', 'resolver'] as $who) {
        expect(wkNotices($w[$who], 'dispute'))->toHaveCount(1, $who);
    }
});

it('writes no member notice in a judge sandbox, where the role-addressed SMS drawer stays as it was', function () {
    $sandbox = \WardenKobo\Workspace\Workspace::create(['name' => 'judge']);
    $warden = new \WardenKobo\Warden\Warden($sandbox->id, $this->clock);
    $draft = $warden->draft(['total_minor' => 1_000_000, 'item' => ['amount_minor' => 900_000], 'carrier_fee_minor' => 100_000, 'parties' => ['seller' => 's', 'carrier' => 'c', 'approver' => 'a']], 'p');
    $deal = $warden->approve($draft, $draft->payloadHash, 'a');
    $escrow = new \WardenKobo\Escrow\Escrow($sandbox->id, $this->clock);

    $escrow->apply($deal->id, EscrowEvent::Dispatch, 'seller', 'd');
    $escrow->apply($deal->id, EscrowEvent::Arrive, 'carrier', 'a');

    expect(DB::table('sms_messages')->whereNotNull('to_user_id')->count())->toBe(0)
        ->and(DB::table('sms_messages')->where('deal_id', $deal->id)->where('to_role', 'buyer')->count())->toBe(1);
});

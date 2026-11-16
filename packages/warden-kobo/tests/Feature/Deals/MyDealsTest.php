<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Blade;
use WardenKobo\Accounts\MemberPayoutAccountResolver;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Deals\DealRow;
use WardenKobo\Deals\MyDeals;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Parties\Grants;
use WardenKobo\Parties\Parties;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Tests\Support\PartyWorld;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\Engine;

// 16.7 (R25, design 20.7): one list of everything a member is part of and what to do next.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    $this->clock = new FakeClock(CarbonImmutable::parse('2026-11-20T12:00:00Z'));
    app()->instance(Engine::BASE_CLOCK, $this->clock);
    app()->bind(PayoutAccountResolver::class, fn () => new MemberPayoutAccountResolver());
    $this->gate = app(PartyGate::class);
    $this->parties = app(Parties::class);
    $this->myDeals = app(MyDeals::class);
});

/** @return array{seller:\WardenKobo\Auth\WkUser, carrier:\WardenKobo\Auth\WkUser, buyer:\WardenKobo\Auth\WkUser, draft:\WardenKobo\Warden\Draft, deal:?\WardenKobo\Escrow\Deal} */
function wkDealFor(bool $approve = true, ?WardenKobo\Auth\WkUser $seller = null, ?WardenKobo\Auth\WkUser $buyer = null): array
{
    $seller ??= PartyWorld::member('Seller');
    $carrier = PartyWorld::member('Carrier');
    $buyer ??= PartyWorld::member('Buyer', account: false);
    PartyWorld::link($seller, $carrier);
    $draft = PartyWorld::draft($seller, $carrier, test()->clock);
    $parties = app(Parties::class);
    foreach ([['proposer', $seller], ['seller', $seller], ['carrier', $carrier], ['approver', $buyer], ['buyer', $buyer]] as [$role, $who]) {
        $parties->add($draft, $role, $who);
    }

    return ['seller' => $seller, 'carrier' => $carrier, 'buyer' => $buyer, 'draft' => $draft, 'deal' => $approve ? app(PartyGate::class)->approve($buyer, $draft, $draft->payloadHash) : null];
}

it('lists only the member\'s own deals, with the item, role, state, amount and next step', function () {
    $mine = wkDealFor();
    $theirs = wkDealFor();

    $rows = $this->myDeals->for($mine['buyer']);

    expect($rows)->toHaveCount(1)->and($rows[0])->toBeInstanceOf(DealRow::class)
        ->and($rows[0]->kind)->toBe('deal')->and($rows[0]->ref)->toBe($mine['draft']->ref)
        ->and($rows[0]->roleKey)->toBe('approver')->and($rows[0]->state)->toBe('funded')
        ->and($rows[0]->amount)->toBe('₦155,000')
        ->and($this->myDeals->for(PartyWorld::member('Nobody')))->toBe([])
        ->and(collect($this->myDeals->for($theirs['seller']))->pluck('ref')->all())->toBe([$theirs['draft']->ref]);
});

it('gives each role its own next step and deadline', function () {
    $w = wkDealFor();

    $seller = $this->myDeals->for($w['seller'])[0];
    $buyer = $this->myDeals->for($w['buyer'])[0];

    expect($seller->roleKey)->toBe('seller')->and($seller->next?->textKey)->toBe('next.funded.seller')
        ->and($seller->next?->deadlineAt?->equalTo($this->clock->now()->addHours(24)))->toBeTrue()
        ->and($seller->deadline?->equalTo($this->clock->now()->addHours(24)))->toBeTrue()
        ->and($buyer->next?->textKey)->toBe('next.funded.buyer');

    $this->gate->apply($w['seller'], $w['deal'], EscrowEvent::Dispatch, 'k1');
    $this->gate->apply($w['carrier'], $w['deal'], EscrowEvent::Arrive, 'k2');
    expect($this->myDeals->for($w['carrier'])[0]->next?->textKey)->toBe('next.arrived.carrier')
        ->and($this->myDeals->for($w['buyer'])[0]->state)->toBe('arrived');
});

it('shows an unapproved draft to its approver with the draft\'s expiry as the deadline', function () {
    $w = wkDealFor(approve: false);

    $row = $this->myDeals->for($w['buyer'])[0];

    expect($row->state)->toBe('drafted')->and($row->next?->textKey)->toBe('next.drafted.approver')
        ->and($row->deadline?->equalTo($w['draft']->expiresAt))->toBeTrue()
        ->and($this->myDeals->for($w['seller'])[0]->next)->toBeNull();
});

it('orders by the nearest deadline first, then by the latest change', function () {
    $seller = PartyWorld::member('Seller');
    $buyer = PartyWorld::member('Buyer', account: false);
    $late = wkDealFor(true, $seller, $buyer);
    $this->gate->apply($seller, $late['deal'], EscrowEvent::Dispatch, 'a1'); // dispatched: 72 hours
    $this->clock->advanceHours(1);
    $soon = wkDealFor(true, $seller, $buyer);                                  // funded: 24 hours

    expect(collect($this->myDeals->for($seller))->pluck('ref')->all())->toBe([$soon['draft']->ref, $late['draft']->ref]);
});

it('lists a deal by a matching grant, and a resolver sees deals but not unapproved drafts', function () {
    $w = wkDealFor();
    wkDealFor(approve: false);
    $origin = PartyWorld::member('Origin');
    $resolver = PartyWorld::member('Resolver');
    app(Grants::class)->grant($origin, 'origin', 'loc:o');
    app(Grants::class)->grant($resolver, 'resolver');

    expect(collect($this->myDeals->for($origin))->pluck('roleKey')->all())->toContain('origin')
        ->and($this->myDeals->for($resolver))->toHaveCount(1)
        ->and($this->myDeals->for($resolver)[0]->roleKey)->toBe('resolver');
});

it('lists pending carrier invites as rows with the invite id', function () {
    $seller = PartyWorld::member('Seller');
    $driver = PartyWorld::member('Driver');
    $id = app(CarrierLinks::class)->invite($seller, PhoneNumber::parse((string) $driver->phone));

    $rows = $this->myDeals->for($driver);

    expect($rows)->toHaveCount(1)->and($rows[0]->kind)->toBe('invite')->and($rows[0]->inviteId)->toBe($id)->and($rows[0]->fromName)->toBe('Seller')
        ->and($rows[0]->deadline?->equalTo($this->clock->now()->addHours(72)))->toBeTrue();
});

it('renders a deal row with its item, role, state label, amount and next step', function () {
    $w = wkDealFor();
    $row = $this->myDeals->for($w['seller'])[0];

    $html = Blade::render('<x-wk::deal-row :row="$row" role-label="Shop" state-label="Paid and waiting" :now="$now" href="/deals/x" />', ['row' => $row, 'now' => $this->clock->now()]);

    expect($html)->toContain('Shop')->toContain('Paid and waiting')->toContain('₦155,000')->toContain('href="/deals/x"')->toContain('wk-chip')
        ->and($html)->not->toMatch('/#[0-9a-fA-F]{3,6}\b/');
});

it('renders an invite row with Accept and Decline actions that have accessible names', function () {
    $seller = PartyWorld::member('Seller');
    $driver = PartyWorld::member('Driver');
    app(CarrierLinks::class)->invite($seller, PhoneNumber::parse((string) $driver->phone));
    $row = $this->myDeals->for($driver)[0];

    $html = Blade::render('<x-wk::deal-row :row="$row" role-label="Carrier" :now="$now" />', ['row' => $row, 'now' => $this->clock->now()]);

    expect($html)->toContain('Seller')->toContain('wire:click="acceptInvite('.$row->inviteId.')"')->toContain('wire:click="declineInvite('.$row->inviteId.')"')
        ->toContain('>Accept<')->toContain('>Decline<');
});

it('renders the empty state through the list\'s slot', function () {
    $html = Blade::render('<x-wk::deal-list :rows="[]" :now="$now"><x-slot:empty><a href="/start">Make one</a></x-slot:empty></x-wk::deal-list>', ['now' => $this->clock->now()]);

    expect($html)->toContain('Make one');
});

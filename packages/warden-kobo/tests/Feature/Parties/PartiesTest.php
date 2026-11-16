<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Parties\Grants;
use WardenKobo\Parties\PartyRefusedException;
use WardenKobo\Parties\Parties;
use WardenKobo\Tests\Support\PartyWorld;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

// 16.4 (R22.1, R22.5-R22.8, design 20.4): who may be a party to a draft.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    $this->clock = new FakeClock(CarbonImmutable::parse('2026-11-20T12:00:00Z'));
    app()->instance(Engine::BASE_CLOCK, $this->clock);
    $this->seller = PartyWorld::member('Seller');
    $this->carrier = PartyWorld::member('Carrier');
    $this->buyer = PartyWorld::member('Buyer', account: false);
    PartyWorld::link($this->seller, $this->carrier);
    $this->draft = PartyWorld::draft($this->seller, $this->carrier, $this->clock);
    $this->parties = app(Parties::class);
});

function wkRefusal(callable $fn): ?string
{
    try {
        $fn();
    } catch (PartyRefusedException $e) {
        return $e->reason;
    }

    return null;
}

it('records proposer, seller, approver, buyer and carrier rows and logs each change', function () {
    $this->parties->add($this->draft, 'proposer', $this->seller, $this->seller);
    $this->parties->add($this->draft, 'seller', $this->seller, $this->seller);
    $this->parties->add($this->draft, 'carrier', $this->carrier, $this->seller);
    $this->parties->add($this->draft, 'approver', $this->buyer, $this->buyer);
    $this->parties->add($this->draft, 'buyer', $this->buyer, $this->buyer);

    expect($this->parties->holders($this->draft->id))->toBe([
        'proposer' => $this->seller->id, 'seller' => $this->seller->id, 'carrier' => $this->carrier->id,
        'approver' => $this->buyer->id, 'buyer' => $this->buyer->id,
    ])->and($this->parties->rolesOf($this->draft->id, $this->seller->id))->toEqualCanonicalizing(['proposer', 'seller'])
        ->and(DB::table('wk_party_log')->where('draft_id', $this->draft->id)->where('action', 'add')->count())->toBe(5);
});

it('refuses an unverified member, a seller or carrier with no payout account, and a driver the seller has not accepted', function () {
    $unverified = PartyWorld::member('Unv', verified: false);
    $noAccount = PartyWorld::member('NoAcct', account: false);
    $stranger = PartyWorld::member('Stranger');

    expect(wkRefusal(fn () => $this->parties->add($this->draft, 'approver', $unverified)))->toBe('unverified')
        ->and(wkRefusal(fn () => $this->parties->add($this->draft, 'seller', $noAccount)))->toBe('no_payout_account')
        ->and(wkRefusal(fn () => $this->parties->add($this->draft, 'carrier', $noAccount)))->toBe('no_payout_account');

    $this->parties->add($this->draft, 'seller', $this->seller);
    expect(wkRefusal(fn () => $this->parties->add($this->draft, 'carrier', $stranger)))->toBe('not_a_linked_carrier');
    expect(DB::table('deal_parties')->count())->toBe(1);
});

it('refuses a carrier before the seller is named, because the driver is the seller\'s accepted contact', function () {
    expect(wkRefusal(fn () => $this->parties->add($this->draft, 'carrier', $this->carrier)))->toBe('seller_first');
});

it('refuses the conflicting pairs: seller with buyer or approver, carrier with seller, buyer or approver', function (string $first, string $second) {
    $member = PartyWorld::member('Both');
    PartyWorld::link($member, $this->carrier);
    // the member takes the first role (as seller: carrier link rules are met by naming themselves seller)
    $this->parties->add($this->draft, $first, $member);

    expect(wkRefusal(fn () => $this->parties->add($this->draft, $second, $member)))->toBe('conflict');
})->with([
    ['seller', 'buyer'], ['seller', 'approver'], ['buyer', 'seller'], ['approver', 'seller'],
    ['approver', 'carrier'], ['buyer', 'carrier'],
]);

it('refuses a carrier who is also the seller', function () {
    $this->parties->add($this->draft, 'seller', $this->seller);
    PartyWorld::link($this->seller, $this->seller);

    expect(wkRefusal(fn () => $this->parties->add($this->draft, 'carrier', $this->seller)))->toBe('conflict');
});

it('lets one member be proposer and seller, and approver and buyer', function () {
    $this->parties->add($this->draft, 'proposer', $this->seller);
    $this->parties->add($this->draft, 'seller', $this->seller);
    $this->parties->add($this->draft, 'approver', $this->buyer);
    $this->parties->add($this->draft, 'buyer', $this->buyer);

    expect(DB::table('deal_parties')->count())->toBe(4);
});

it('refuses a role that is already taken, a role that is not per-deal, and any change after approval', function () {
    $this->parties->add($this->draft, 'approver', $this->buyer);
    $other = PartyWorld::member('Other');

    expect(wkRefusal(fn () => $this->parties->add($this->draft, 'approver', $other)))->toBe('role_taken')
        ->and(fn () => $this->parties->add($this->draft, 'resolver', $other))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $this->parties->add($this->draft, 'origin', $other))->toThrow(InvalidArgumentException::class);

    (new Warden(Workspace::live()->id, $this->clock))->approve($this->draft, $this->draft->payloadHash, "user:{$this->buyer->id}");
    expect(wkRefusal(fn () => $this->parties->add($this->draft, 'buyer', $this->buyer)))->toBe('draft_closed');
});

it('removes a party and logs it', function () {
    $this->parties->add($this->draft, 'approver', $this->buyer);
    $this->parties->remove($this->draft, 'approver', $this->buyer);

    expect($this->parties->holders($this->draft->id))->toBe([])
        ->and(DB::table('wk_party_log')->where('action', 'remove')->count())->toBe(1);
});

it('creates owner grants: origin and destination scoped, resolver unscoped, seller scoped to a supplier', function () {
    $grants = app(Grants::class);
    $staff = PartyWorld::member('Staff');

    $grants->grant($staff, 'origin', 'loc:o', null);
    $grants->grant($staff, 'resolver');
    $grants->grant($staff, 'seller', 'supplier:7');
    $grants->grant($staff, 'origin', 'loc:o'); // the same grant twice is one grant

    expect(DB::table('wk_grants')->where('user_id', $staff->id)->count())->toBe(3)
        ->and($grants->holderOf('seller', 'supplier:7', Workspace::live()->id))->toBe($staff->id)
        ->and($grants->holderOf('seller', 'supplier:8', Workspace::live()->id))->toBeNull()
        ->and(fn () => $grants->grant($staff, 'origin'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $grants->grant($staff, 'resolver', 'loc:o'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $grants->grant($staff, 'buyer', 'x'))->toThrow(InvalidArgumentException::class);
});

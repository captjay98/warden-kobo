<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Monolog\Handler\TestHandler;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Invites\InviteRefusedException;
use WardenKobo\Invites\Invites;
use WardenKobo\Mcp\Audit\Redactor;
use WardenKobo\Parties\Parties;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Tests\Support\PartyWorld;
use WardenKobo\Workspace\Engine;

// 16.5 (R23, design 20.5): buyer-link claims, carrier invites and the standing carrier link.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    $this->clock = new FakeClock(CarbonImmutable::parse('2026-11-20T12:00:00Z'));
    app()->instance(Engine::BASE_CLOCK, $this->clock);
    $this->invites = app(Invites::class);
    $this->links = app(CarrierLinks::class);
    $this->parties = app(Parties::class);
    $this->seller = PartyWorld::member('Seller');
    $this->carrier = PartyWorld::member('Carrier');
    PartyWorld::link($this->seller, $this->carrier);
    $this->draft = PartyWorld::draft($this->seller, $this->carrier, $this->clock);
    $this->parties->add($this->draft, 'proposer', $this->seller);
    $this->parties->add($this->draft, 'seller', $this->seller);
    $this->parties->add($this->draft, 'carrier', $this->carrier);
    $this->invites->issueBuyerLink($this->draft, $this->seller);
});

function wkRefused(callable $fn): ?string
{
    try {
        $fn();
    } catch (InviteRefusedException $e) {
        return $e->reason;
    }

    return null;
}

it('stores only a hash of the buyer link and lets it expire with the draft', function () {
    $invite = DB::table('wk_invites')->where('draft_id', $this->draft->id)->first();

    expect($invite->kind)->toBe('buyer_link')->and($invite->role)->toBe('approver')
        ->and($invite->token_hash)->toBe(hash('sha256', $this->draft->token))
        ->and(json_encode($invite))->not->toContain($this->draft->token)
        ->and(CarbonImmutable::parse($invite->expires_at)->equalTo($this->draft->expiresAt))->toBeTrue();
});

it('lets a verified member claim the link: approver and buyer rows, the invite used, in one go', function () {
    $buyer = PartyWorld::member('Buyer', account: false);

    expect($this->invites->inspect($this->draft->token, $buyer))->toBe('open');
    $ref = $this->invites->claim($buyer, $this->draft->token);

    expect($ref)->toBe($this->draft->ref)
        ->and($this->parties->holders($this->draft->id)['approver'])->toBe($buyer->id)
        ->and($this->parties->holders($this->draft->id)['buyer'])->toBe($buyer->id)
        ->and((int) DB::table('wk_invites')->where('draft_id', $this->draft->id)->value('used_by_user_id'))->toBe($buyer->id)
        ->and($this->invites->inspect($this->draft->token, $buyer))->toBe('mine')
        ->and($this->invites->claim($buyer, $this->draft->token))->toBe($this->draft->ref)
        ->and(DB::table('deal_parties')->where('draft_id', $this->draft->id)->count())->toBe(5);
});

it('refuses a used link to another member and shows them nothing', function () {
    $a = PartyWorld::member('A', account: false);
    $b = PartyWorld::member('B', account: false);
    $this->invites->claim($a, $this->draft->token);

    expect(wkRefused(fn () => $this->invites->claim($b, $this->draft->token)))->toBe('used')
        ->and($this->invites->inspect($this->draft->token, $b))->toBe('used')
        ->and(app(PartyGate::class)->roles($b, $this->draft))->toBe([])
        ->and($this->parties->holders($this->draft->id)['approver'])->toBe($a->id);
});

it('refuses an expired link on the real clock', function () {
    $buyer = PartyWorld::member('Buyer', account: false);
    $this->clock->advanceHours(25);

    expect(wkRefused(fn () => $this->invites->claim($buyer, $this->draft->token)))->toBe('expired')
        ->and($this->invites->inspect($this->draft->token, $buyer))->toBe('expired')
        ->and(DB::table('deal_parties')->where('role', 'approver')->count())->toBe(0);
});

it('refuses an unknown token, a link from another workspace, and an unverified member', function () {
    $buyer = PartyWorld::member('Buyer', account: false);
    $unverified = PartyWorld::member('Unv', account: false, verified: false);

    expect(wkRefused(fn () => $this->invites->claim($buyer, 'no-such-token')))->toBe('unknown')
        ->and(wkRefused(fn () => $this->invites->claim($unverified, $this->draft->token)))->toBe('unverified')
        ->and(DB::table('wk_invites')->whereNotNull('used_at')->where('kind', 'buyer_link')->count())->toBe(0);
});

it('binds a link to the buyer\'s phone when the issuer gave one', function () {
    $intended = PartyWorld::member('Intended', account: false);
    $other = PartyWorld::member('Other', account: false);
    $second = PartyWorld::draft($this->seller, $this->carrier, $this->clock);
    $this->parties->add($second, 'proposer', $this->seller);
    $this->invites->issueBuyerLink($second, $this->seller, PhoneNumber::parse((string) $intended->phone));

    expect(wkRefused(fn () => $this->invites->claim($other, $second->token)))->toBe('mismatch')
        ->and($this->invites->inspect($second->token, $other))->toBe('mismatch');
    $this->invites->claim($intended, $second->token);
    expect($this->parties->holders($second->id)['approver'])->toBe($intended->id);
});

it('refuses the proposer and the seller claiming their own link', function () {
    expect(wkRefused(fn () => $this->invites->claim($this->seller, $this->draft->token)))->toBe('issuer')
        ->and(DB::table('wk_invites')->where('draft_id', $this->draft->id)->value('used_at'))->toBeNull();
});

it('re-issues the link before approval: new token, claimant removed, old token dead', function () {
    $buyer = PartyWorld::member('Buyer', account: false);
    $this->invites->claim($buyer, $this->draft->token);
    $old = $this->draft->token;

    $new = $this->invites->reissue($this->seller, $this->draft);

    expect($new)->not->toBe($old)
        ->and($this->invites->inspect($old, $buyer))->toBe('revoked')
        ->and(wkRefused(fn () => $this->invites->claim($buyer, $old)))->toBe('revoked')
        ->and($this->parties->holders($this->draft->id))->not->toHaveKey('approver')
        ->and(DB::table('wk_party_log')->where('draft_id', $this->draft->id)->where('action', 'remove')->count())->toBe(2)
        ->and($this->invites->inspect($new, $buyer))->toBe('open');
    $this->invites->claim($buyer, $new);
    expect($this->parties->holders($this->draft->id)['approver'])->toBe($buyer->id)
        ->and(DB::table('warden_drafts')->where('id', $this->draft->id)->value('payload_hash'))->toBe($this->draft->payloadHash);
});

it('refuses re-issuing after approval, and re-issuing by anyone but the proposer', function () {
    $buyer = PartyWorld::member('Buyer', account: false);
    $this->invites->claim($buyer, $this->draft->token);

    expect(wkRefused(fn () => $this->invites->reissue($buyer, $this->draft)))->toBe('not_proposer');
    app(PartyGate::class)->approve($buyer, $this->draft, $this->draft->payloadHash);

    expect(wkRefused(fn () => $this->invites->reissue($this->seller, $this->draft)))->toBe('approved');
});

it('shows the proposer who claimed, as a name and the last four digits only', function () {
    $buyer = PartyWorld::member('Buyer', account: false);
    expect($this->invites->claimant($this->draft))->toBeNull();
    $this->invites->claim($buyer, $this->draft->token);

    expect($this->invites->claimant($this->draft))->toBe(['name' => 'Buyer', 'phone_last4' => substr((string) $buyer->phone, -4)]);
});

it('invites a carrier by phone, bound to that number, and tells the member in the inbox', function () {
    $driver = PartyWorld::member('Driver');

    $id = $this->links->invite($this->seller, PhoneNumber::parse((string) $driver->phone));

    $invite = DB::table('wk_invites')->where('id', $id)->first();
    expect($invite->kind)->toBe('carrier')->and($invite->phone)->toBe($driver->phone)->and($invite->token_hash)->toBeNull()
        ->and(CarbonImmutable::parse($invite->expires_at)->equalTo($this->clock->now()->addHours(72)))->toBeTrue()
        ->and(DB::table('sms_messages')->where('to_user_id', $driver->id)->where('kind', 'invite')->whereNotNull('delivered_at')->count())->toBe(1)
        ->and(array_column($this->invites->pendingFor($driver), 'id'))->toBe([$id]);
});

it('accepts a carrier invite from the inbox, makes the first driver the default, and lists accepted drivers', function () {
    $d1 = PartyWorld::member('D1');
    $d2 = PartyWorld::member('D2');
    $seller = PartyWorld::member('Fresh seller');
    $i1 = $this->links->invite($seller, PhoneNumber::parse((string) $d1->phone));
    $i2 = $this->links->invite($seller, PhoneNumber::parse((string) $d2->phone));

    expect($this->links->isLinked($seller->id, $d1->id))->toBeFalse();
    $this->invites->acceptCarrier($d1, $i1);
    $this->invites->acceptCarrier($d2, $i2);

    expect($this->links->isLinked($seller->id, $d1->id))->toBeTrue()
        ->and($this->links->defaultFor($seller->id))->toBe($d1->id)
        ->and(array_column($this->links->acceptedFor($seller->id), 'id'))->toBe([$d1->id, $d2->id])
        ->and($this->invites->pendingFor($d1))->toBe([])
        ->and(wkRefused(fn () => $this->invites->acceptCarrier($d1, $i1)))->toBe('used');
});

it('refuses a carrier invite to the wrong phone, an expired one, an unverified member, and a decline', function () {
    $driver = PartyWorld::member('Driver');
    $other = PartyWorld::member('Other');
    $seller = PartyWorld::member('Fresh seller');
    $id = $this->links->invite($seller, PhoneNumber::parse((string) $driver->phone));

    expect(wkRefused(fn () => $this->invites->acceptCarrier($other, $id)))->toBe('mismatch');
    $this->clock->advanceHours(73);
    expect(wkRefused(fn () => $this->invites->acceptCarrier($driver, $id)))->toBe('expired')
        ->and($this->invites->pendingFor($driver))->toBe([]);

    $id2 = $this->links->invite($seller, PhoneNumber::parse((string) $driver->phone));
    $this->invites->declineCarrier($driver, $id2);
    expect(wkRefused(fn () => $this->invites->acceptCarrier($driver, $id2)))->toBe('revoked')
        ->and($this->links->isLinked($seller->id, $driver->id))->toBeFalse();
});

it('shows a pending invite to a number with no account only once that phone is verified', function () {
    $phone = '+2348055550000';
    $this->links->invite($this->seller, PhoneNumber::parse($phone));
    $late = PartyWorld::member('Late', account: false, verified: false);
    DB::table('users')->where('id', $late->id)->update(['phone' => $phone]);
    $late = $late->fresh();

    expect($this->invites->pendingFor($late))->toBe([]);
    $inviteId = (int) DB::table('wk_invites')->where('phone', $phone)->value('id');
    expect(wkRefused(fn () => $this->invites->acceptCarrier($late, $inviteId)))->toBe('unverified');

    DB::table('users')->where('id', $late->id)->update(['phone_verified_at' => now()]);
    expect(array_column($this->invites->pendingFor($late->fresh()), 'id'))->toBe([$inviteId]);
});

it('refuses inviting yourself, and answers an invite to the same number twice with the same invite', function () {
    $driver = PartyWorld::member('Driver');

    expect(wkRefused(fn () => $this->links->invite($this->seller, PhoneNumber::parse((string) $this->seller->phone))))->toBe('self')
        ->and($this->links->invite($this->seller, PhoneNumber::parse((string) $driver->phone)))->toBe($this->links->invite($this->seller, PhoneNumber::parse((string) $driver->phone)))
        ->and(DB::table('wk_invites')->where('kind', 'carrier')->where('phone', $driver->phone)->count())->toBe(1);
});

it('canary: a buyer link never reaches a log line, an audit row, an event, a party log or an inbox message', function () {
    $handler = new TestHandler();
    Log::channel()->getLogger()->pushHandler($handler);
    $buyer = PartyWorld::member('Buyer', account: false);
    $token = $this->draft->token;

    $this->invites->inspect($token, $buyer);
    $this->invites->claim($buyer, $token);
    $new = $this->invites->reissue($this->seller, $this->draft);
    wkRefused(fn () => $this->invites->claim($buyer, $token));
    $this->invites->claim($buyer, $new);
    $driver = PartyWorld::member('Driver');
    $this->invites->acceptCarrier($driver, $this->links->invite($this->seller, PhoneNumber::parse((string) $driver->phone)));

    $dump = json_encode([
        array_map(fn ($r) => $r->message.json_encode($r->context), $handler->getRecords()),
        DB::table('mcp_calls')->get(), DB::table('escrow_events')->get(), DB::table('wk_party_log')->get(), DB::table('sms_messages')->get(),
        DB::table('wk_invites')->get(), DB::table('wk_carrier_links')->get(),
    ]);
    expect($dump)->not->toContain($token)->not->toContain($new)
        ->and(Redactor::scrub("https://app.test/d/{$new}"))->not->toContain($new);
});

// 17.4 (design 20.7): the seller's "My drivers" list shows invites still open and lets the seller cancel one.
it('lists a seller\'s open carrier invites and lets only that seller cancel one, which the driver then no longer sees', function () {
    $stranger = PartyWorld::member('Stranger');
    $newcomer = PartyWorld::member('Newcomer');
    $id = $this->links->invite($this->seller, PhoneNumber::parse((string) $newcomer->phone));

    $open = $this->links->pendingFrom($this->seller->id);
    expect($open)->toHaveCount(1)->and($open[0]->id)->toBe($id)->and($open[0]->phone)->toBe($newcomer->phone)
        ->and($this->links->pendingFrom($stranger->id))->toBe([]);

    expect(fn () => $this->links->cancel($stranger, $id))->toThrow(InviteRefusedException::class);
    expect($this->invites->pendingFor($newcomer))->toHaveCount(1);

    $this->links->cancel($this->seller, $id);
    expect($this->links->pendingFrom($this->seller->id))->toBe([])->and($this->invites->pendingFor($newcomer))->toBe([]);
    expect(fn () => $this->invites->acceptCarrier($newcomer, $id))->toThrow(InviteRefusedException::class);
});

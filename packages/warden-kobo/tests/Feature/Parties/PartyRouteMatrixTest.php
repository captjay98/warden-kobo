<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Accounts\MemberPayoutAccountResolver;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Invites\InviteRefusedException;
use WardenKobo\Invites\Invites;
use WardenKobo\Parties\Parties;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Tests\Support\PartyWorld;
use WardenKobo\Testing\PartyRouteMatrix;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

// 16.10 (R22, R23.5, design 20.13): the matrix helper the apps run over their routes, and the second user on a claimed link.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    $this->clock = new FakeClock(CarbonImmutable::parse('2026-11-20T12:00:00Z'));
    app()->instance(Engine::BASE_CLOCK, $this->clock);
    app()->bind(PayoutAccountResolver::class, fn () => new MemberPayoutAccountResolver());
});

/** @return array{seller:WkUser, carrier:WkUser, buyer:WkUser, draft:\WardenKobo\Warden\Draft} */
function wkMatrixDeal(): array
{
    $seller = PartyWorld::member('Seller');
    $carrier = PartyWorld::member('Carrier');
    $buyer = PartyWorld::member('Buyer', account: false);
    PartyWorld::link($seller, $carrier);
    $draft = PartyWorld::draft($seller, $carrier, test()->clock);
    foreach ([['proposer', $seller], ['seller', $seller], ['carrier', $carrier]] as [$role, $who]) {
        app(Parties::class)->add($draft, $role, $who);
    }
    app(Invites::class)->issueBuyerLink($draft, $seller);
    app(Invites::class)->claim($buyer, $draft->token);

    return compact('seller', 'carrier', 'buyer', 'draft');
}

function wkMatrixActors(array $w): array
{
    $sandbox = Workspace::create(['name' => 'judge']);

    return [
        'non_party' => PartyWorld::member('Outsider'),
        'wrong_role' => $w['buyer'],
        'right_party' => $w['seller'],
        'judge' => WkUser::forceCreate(['name' => 'J', 'password' => 'x', 'kind' => 'judge', 'workspace_id' => $sandbox->id]),
        'other_kind' => WkUser::forceCreate(['name' => 'O', 'password' => 'x', 'kind' => 'owner', 'workspace_id' => Workspace::owner()->id]),
    ];
}

it('classifies a response or an exception into the outcome the matrix expects', function () {
    expect(PartyRouteMatrix::classify(fn () => response('', 302)))->toBe('redirect')
        ->and(PartyRouteMatrix::classify(fn () => response('', 401)))->toBe('redirect')
        ->and(PartyRouteMatrix::classify(fn () => response('', 404)))->toBe('not_found')
        ->and(PartyRouteMatrix::classify(fn () => response('', 403)))->toBe('unauthorized')
        ->and(PartyRouteMatrix::classify(fn () => response('', 200)))->toBe('ok')
        ->and(PartyRouteMatrix::classify(fn () => 'anything'))->toBe('ok')
        ->and(PartyRouteMatrix::classify(fn () => throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException()))->toBe('not_found')
        ->and(PartyRouteMatrix::classify(fn () => throw new \WardenKobo\Escrow\UnauthorizedActorException(EscrowEvent::Dispatch, 'buyer')))->toBe('unauthorized')
        ->and(PartyRouteMatrix::classify(fn () => throw new \RuntimeException('x')))->toBe('error:RuntimeException');
});

it('passes a gated action: signed out redirected, non-party not found, wrong role refused, right party served, judge and other kind not found', function () {
    $w = wkMatrixDeal();
    $deal = app(PartyGate::class)->approve($w['buyer'], $w['draft'], $w['draft']->payloadHash);
    $call = function (?WkUser $as) use ($deal) {
        if ($as === null) {
            return redirect('/sign-in');
        }

        return app(PartyGate::class)->apply($as, $deal, EscrowEvent::Dispatch, 'matrix-dispatch');
    };

    $failures = PartyRouteMatrix::failures($call, wkMatrixActors($w), fn () => [DB::table('kobo_entries')->count(), DB::table('escrow_events')->count(), DB::table('escrow_deals')->value('state')]);

    expect($failures)->toBe([]);
    expect(DB::table('escrow_deals')->value('state'))->toBe('dispatched'); // the right party's call really ran, last
});

it('fails the matrix for an action that forgot its membership check, naming the actor and the outcome', function () {
    $w = wkMatrixDeal();
    $deal = app(PartyGate::class)->approve($w['buyer'], $w['draft'], $w['draft']->payloadHash);
    $leaky = fn (?WkUser $as) => $as === null ? redirect('/sign-in') : app(\WardenKobo\Escrow\Escrow::class, ['workspaceId' => $deal->workspaceId, 'clock' => $this->clock, 'resolver' => new MemberPayoutAccountResolver()])
        ->apply($deal->id, EscrowEvent::Dispatch, 'seller', 'leaky-'.($as->id));

    $failures = PartyRouteMatrix::failures($leaky, wkMatrixActors($w), fn () => [DB::table('escrow_events')->count()]);

    expect(implode("\n", $failures))->toContain('non_party')->toContain('expected not_found')->toContain('got ok');
});

it('refuses the second user on a claimed link: no claim, no approval, no deal data', function () {
    $w = wkMatrixDeal(); // A (the buyer) claimed the link
    $b = PartyWorld::member('Second');
    $invites = app(Invites::class);

    expect($invites->inspect($w['draft']->token, $b))->toBe('used');
    $reason = null;
    try {
        $invites->claim($b, $w['draft']->token);
    } catch (InviteRefusedException $e) {
        $reason = $e->reason;
        $body = $e->getMessage();
    }

    expect($reason)->toBe('used')
        ->and($body)->not->toContain((string) $w['draft']->ref)->not->toContain('155,000')->not->toContain('15500000')->not->toContain($w['seller']->name)
        ->and(fn () => app(PartyGate::class)->approve($b, $w['draft'], $w['draft']->payloadHash))->toThrow(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class)
        ->and(DB::table('warden_approvals')->count())->toBe(0)
        ->and(app(Parties::class)->holders($w['draft']->id)['approver'])->toBe($w['buyer']->id);
});

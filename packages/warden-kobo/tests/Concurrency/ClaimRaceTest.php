<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Invites\Invites;
use WardenKobo\Parties\Parties;
use WardenKobo\Tests\Support\PartyWorld;
use WardenKobo\Tests\Support\Workers;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

// 16.5 P11 (R23.6): two members claim the same buyer link at the same moment; one wins, one party row, the loser sees nothing.

uses(DatabaseMigrations::class);

it('P11: simultaneous claims give exactly one winner, one party row, and the loser sees no deal data', function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    $clock = new FakeClock(CarbonImmutable::parse('2026-11-20T12:00:00Z'));
    app()->instance(Engine::BASE_CLOCK, $clock);

    foreach (range(1, 4) as $round) {
        $seller = PartyWorld::member('S');
        $carrier = PartyWorld::member('C');
        PartyWorld::link($seller, $carrier);
        $draft = PartyWorld::draft($seller, $carrier, $clock);
        $parties = app(Parties::class);
        $parties->add($draft, 'proposer', $seller);
        $parties->add($draft, 'seller', $seller);
        app(Invites::class)->issueBuyerLink($draft, $seller);
        $a = PartyWorld::member('A', account: false);
        $b = PartyWorld::member('B', account: false);

        $out = Workers::race([
            ['action' => 'claim', 'workspace' => Workspace::live()->id, 'user' => $a->id, 'token' => $draft->token, 'now' => '2026-11-20T12:00:00Z'],
            ['action' => 'claim', 'workspace' => Workspace::live()->id, 'user' => $b->id, 'token' => $draft->token, 'now' => '2026-11-20T12:00:00Z'],
        ]);

        $ok = array_values(array_filter($out, fn ($o) => $o['ok'] === true));
        $lost = array_values(array_filter($out, fn ($o) => $o['ok'] === false));
        expect($ok)->toHaveCount(1, json_encode($out))->and($lost)->toHaveCount(1)
            ->and(DB::table('deal_parties')->where('draft_id', $draft->id)->where('role', 'approver')->count())->toBe(1)
            ->and(DB::table('deal_parties')->where('draft_id', $draft->id)->where('role', 'buyer')->count())->toBe(1);
        // the loser's refusal is the plain "used" reason and carries no deal data
        expect($lost[0]['error'])->toBe(\WardenKobo\Invites\InviteRefusedException::class)
            ->and($lost[0]['message'])->not->toContain($draft->ref)->not->toContain('15500000')->not->toContain($draft->token);
    }
})->group('concurrency');

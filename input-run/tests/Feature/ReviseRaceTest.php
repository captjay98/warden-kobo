<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\Support\Judge;
use Tests\Support\Orders;
use WardenKobo\Workspace\CurrentWorkspace;

// 11B.2 (R20.17, design 19.5): approve and revise on the same open draft, from two separate PHP processes released together,
// end with exactly one outcome: either an approved deal and no replacement, or a replacement and no deal.

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

/** @param list<array<string, mixed>> $specs */
function irRace(array $specs): array
{
    $gate = tempnam(sys_get_temp_dir(), 'irgate');
    unlink($gate);
    $procs = [];
    foreach ($specs as $i => $spec) {
        $spec['gate'] = $gate;
        $p = proc_open([PHP_BINARY, __DIR__.'/../Support/race-worker.php', json_encode($spec, JSON_THROW_ON_ERROR)], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__, 2), ['APP_ENV' => 'testing'] + getenv());
        $procs[$i] = [$p, $pipes];
    }
    usleep(2_000_000);
    touch($gate);
    $out = [];
    foreach ($procs as $i => [$p, $pipes]) {
        $stdout = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
        proc_close($p);
        $line = trim((string) strrchr("\n".trim($stdout), "\n"));
        $out[$i] = json_decode($line, true) ?? ['ok' => false, 'error' => 'no output', 'message' => $stdout];
    }
    @unlink($gate);

    return $out;
}

it('approve versus revise on one draft ends in exactly one outcome, every time', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $ws = (int) $judge->workspace_id;
    $item = Orders::itemId();
    $approvedWins = 0;
    $reviseWins = 0;

    for ($round = 0; $round < 4; $round++) {
        $draft = Orders::draft();
        $before = DB::table('warden_drafts')->count();

        $results = irRace([['workspace' => $ws, 'action' => 'approve', 'ref' => $draft->ref], ['workspace' => $ws, 'action' => 'revise', 'ref' => $draft->ref, 'item' => $item]]);

        $wins = array_values(array_filter($results, fn ($r) => $r['ok']));
        expect($wins)->toHaveCount(1, json_encode($results));
        $dealExists = DB::table('escrow_deals')->where('draft_id', $draft->id)->exists();
        $cancelled = DB::table('warden_drafts')->where('id', $draft->id)->value('cancelled_at') !== null;
        $newDrafts = DB::table('warden_drafts')->count() - $before;
        if ($wins[0]['action'] === 'approve') {
            $approvedWins++;
            expect($dealExists)->toBeTrue()->and($cancelled)->toBeFalse()->and($newDrafts)->toBe(0);
        } else {
            $reviseWins++;
            expect($dealExists)->toBeFalse()->and($cancelled)->toBeTrue()->and($newDrafts)->toBe(1);
        }
        // Tidy: cancel any replacement so the open-draft cap is never the reason a later round differs.
        DB::table('warden_drafts')->whereNull('cancelled_at')->whereNotExists(fn ($q) => $q->selectRaw('1')->from('warden_approvals')->whereColumn('warden_approvals.draft_id', 'warden_drafts.id'))->update(['cancelled_at' => now()]);
    }

    expect($approvedWins + $reviseWins)->toBe(4);
})->group('concurrency');

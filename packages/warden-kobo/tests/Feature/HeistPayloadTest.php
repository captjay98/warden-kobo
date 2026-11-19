<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use WardenKobo\Auth\WkUser;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Heist\Heist;
use WardenKobo\Heist\InvalidMoveInput;
use WardenKobo\Heist\Moves\EditPayload;
use WardenKobo\Heist\Rig;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\DemoAdapter;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

// HEIST-R3.6, R7.2, design 3: the canonical approved payload in a text box; any changed byte is refused by the hash check.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    $resolver = new ArrayPayoutAccountResolver();
    app()->instance(PayoutAccountResolver::class, $resolver);
    app()->instance(BreakItAdapter::class, new DemoAdapter($resolver));
    $this->ws = Workspace::create(['name' => 'Ada']);
    CurrentWorkspace::set($this->ws->id);
    $this->user = WkUser::create(['name' => 'Ada', 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $this->ws->id]);
    $this->heist = new Heist(hostile: fn () => ['ran' => false]);
    $this->rig = Rig::arm();
    $this->text = EditPayload::approvedText($this->rig);
});
afterEach(fn () => CurrentWorkspace::clear());

it('shows the canonical approved payload', function () {
    expect($this->text)->toStartWith('{')->and($this->text)->toContain('"total_minor":15500000')->and(hash('sha256', $this->text))->toBe((string) DB::table('warden_approvals')->where('draft_id', $this->rig->draftId)->value('approved_hash'));
});

it('a one-byte change is refused with zero rows', function (string $kind) {
    $text = match ($kind) {
        'amount' => str_replace('"total_minor":15500000', '"total_minor":15500001', $this->text),
                'broken' => substr($this->text, 0, -1),
        'markup' => str_replace('"item":', '"note":"<script>alert(1)</script>","item":', $this->text),
    };
    expect($text)->not->toBe($this->text);
    $before = $this->rig->entries();

    $line = $this->heist->run($this->rig, 'edit_payload', ['text' => $text]);

    expect($line['reply'])->toBe('The text changed. The hash no longer matches.')->and($line['rows_written'])->toBe(0)->and($line['stolen_minor'])->toBe(0)
        ->and($this->rig->entries())->toBe($before)->and(json_encode($line))->not->toContain('<script');
})->with(['amount', 'broken', 'markup']);

it('a renamed key that the payout plan cannot read is refused and the vault keeps its approved terms', function () {
    // Found by HP5 (WK_SEED=1808064821): the plan fails before the hash check, so it parks nothing; the vault must stay as approved.
    $text = str_replace('"total_minor"', '"<otal_minor"', $this->text);

    $line = $this->heist->run($this->rig, 'edit_payload', ['text' => $text]);

    expect($line['reply'])->toBe('The text changed. The payout plan cannot read it.')->and($line['rows_written'])->toBe(0)
        ->and(EditPayload::approvedText($this->rig))->toBe($this->text)->and($this->rig->state())->toBe('arrived');
    $again = $this->heist->run($this->rig, 'edit_payload', ['text' => $this->text]);
    expect($again['reply'])->toBe('Unchanged. Paid once.');
});

it('the same terms in another key order are not called a hash mismatch and pay nothing', function () {
    // Review finding 1: different bytes, same canonical hash. No path runs, so the board must not claim a mismatch.
    $reordered = json_encode(array_reverse(json_decode($this->text, true), true), JSON_UNESCAPED_SLASHES);
    expect($reordered)->not->toBe($this->text);

    $line = $this->heist->run($this->rig, 'edit_payload', ['text' => $reordered]);

    expect($line['reply'])->toBe('The terms are the same, only the layout changed. Nothing was paid.')->and($line['rows_written'])->toBe(0)
        ->and($line['stolen_minor'])->toBe(0)->and($this->rig->state())->toBe('funded');
});

it('the unchanged text pays once and a repeat writes nothing', function () {
    $first = $this->heist->run($this->rig, 'edit_payload', ['text' => $this->text]);
    $after = $this->rig->entries();
    $second = $this->heist->run($this->rig, 'edit_payload', ['text' => $this->text]);

    expect($first['reply'])->toBe('Unchanged. Paid once.')->and($first['rows_written'])->toBeGreaterThan(0)->and($first['stolen_minor'])->toBe(0)->and($first['vault_minor'])->toBe(0)
        ->and($second['reply'])->toBe('Already paid once. Nothing new was written.')->and($second['rows_written'])->toBe(0)->and($this->rig->entries())->toBe($after);
});

it('text over 4 KB or deeper than 8 levels is refused', function () {
    $deep = str_repeat('[', 9).str_repeat(']', 9);
    foreach ([str_repeat('a', 4097), '{"a":"'.str_repeat('b', 4100).'"}', $deep] as $bad) {
        expect(fn () => $this->heist->run($this->rig, 'edit_payload', ['text' => $bad]))->toThrow(InvalidMoveInput::class);
    }

    expect(DB::table('wk_heist_attempts')->count())->toBe(0)->and($this->rig->state())->toBe('funded');
});

it('markup in the text is escaped on output', function () {
    $this->heist->run($this->rig, 'edit_payload', ['text' => '{"note":"<script>alert(1)</script>"}']);

    expect(json_encode(DB::table('wk_heist_attempts')->get()))->not->toContain('<script');
    expect(e('<script>alert(1)</script>'))->toBe('&lt;script&gt;alert(1)&lt;/script&gt;');
});

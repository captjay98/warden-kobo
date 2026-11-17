<?php

declare(strict_types=1);

use App\Livewire\OrderApproval;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\Judge;
use Tests\Support\Orders;
use WardenKobo\Auth\WkUser;
use WardenKobo\Workspace\CurrentWorkspace;

// Review A1: the place map reads only the farm gate the deal names, never every farm of the workspace.

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

it('looks up one farm profile by the destination ref, not every farm in the workspace', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $draft = Orders::draft();
    $ws = (int) DB::table('farm_profiles')->value('workspace_id');
    $template = (array) DB::table('farm_profiles')->where('workspace_id', $ws)->first();
    foreach ([2, 3, 4] as $n) {
        unset($template['id']);
        $owner = WkUser::create(['name' => "Farmer {$n}", 'password' => 'x', 'kind' => 'judge', 'workspace_id' => $ws]);
        DB::table('farm_profiles')->insert([...$template, 'farm_gate_ref' => "farm:other-{$n}", 'user_id' => $owner->id, 'farm_name' => "Other farm {$n}"]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();
    Livewire::actingAs($judge)->test(OrderApproval::class, ['token' => $draft->token])->assertSee('Farm gate');
    $farmQueries = collect(DB::getQueryLog())->filter(fn (array $q): bool => str_contains($q['query'], 'farm_profiles'))
        ->filter(fn (array $q): bool => str_contains($q['query'], 'farm_gate_ref'));
    $unscoped = collect(DB::getQueryLog())->filter(fn (array $q): bool => preg_match('/from "farm_profiles"/', $q['query']) === 1 && ! str_contains($q['query'], 'farm_gate_ref'));

    expect($farmQueries)->toHaveCount(1)->and($farmQueries->first()['bindings'])->toContain($draft->payload['locations']['destination']);
    // Nothing reads the whole table for the map (the render itself may read the member's own profile elsewhere).
    expect($unscoped->filter(fn (array $q): bool => ! str_contains($q['query'], '"user_id"') && ! str_contains($q['query'], '"id"')))->toHaveCount(0);
});

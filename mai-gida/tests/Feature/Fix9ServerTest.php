<?php

declare(strict_types=1);

use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use WardenKobo\Workspace\Workspace;

// Fix round 9 (server): GET /agents says each linked carrier's kind (agent | caretaker; a link with no stored kind reads agent)
// and the landlord's name. Uses the f6* helpers of Fix6ServerTest (run the Feature folder).

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    Workspace::live();
});

test('GET /agents carries the kind and landlord name of each linked carrier, existing keys unchanged', function (string $kind): void {
    [$landlord, $carrier] = f6Landlord($kind);
    Sanctum::actingAs($landlord);

    $row = $this->getJson('/api/v1/agents')->assertOk()->json('data.0');
    expect($row)->toBe(['id' => (int) $carrier->id, 'name' => $carrier->name, 'is_default' => $row['is_default'], 'kind' => $kind, 'landlord_name' => $landlord->name]);
})->with(['agent', 'caretaker']);

test('a legacy link with no stored kind reads agent', function (): void {
    [$landlord] = f6Landlord('caretaker');
    DB::table('carrier_kinds')->delete();
    Sanctum::actingAs($landlord);

    $this->getJson('/api/v1/agents')->assertOk()->assertJsonPath('data.0.kind', 'agent')->assertJsonPath('data.0.landlord_name', $landlord->name);
});

test('one landlord with an agent and a caretaker sees each kind on its own row', function (): void {
    [$landlord, $caretaker] = f6Landlord('caretaker');
    [$agent, $phone] = f6Member('Agent '.random_int(1, 9999));
    Sanctum::actingAs($landlord);
    $this->postJson('/api/v1/agents/invite', ['phone' => $phone, 'kind' => 'agent'])->assertCreated();
    Sanctum::actingAs($agent);
    $id = $this->getJson('/api/v1/agents/invites')->assertOk()->json('data.0.id');
    $this->postJson("/api/v1/agents/invites/{$id}/accept", [])->assertOk();

    Sanctum::actingAs($landlord);
    $kinds = collect($this->getJson('/api/v1/agents')->assertOk()->json('data'))->pluck('kind', 'id')->all();
    expect($kinds)->toBe([(int) $caretaker->id => 'caretaker', (int) $agent->id => 'agent']);
});

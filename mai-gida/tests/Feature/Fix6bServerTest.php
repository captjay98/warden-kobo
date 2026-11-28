<?php

declare(strict_types=1);

use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use WardenKobo\Workspace\Workspace;

// Fix round 6b (server): the listing says who listed the flat, and next_action labels fit a 390 px chip.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    Workspace::live();
});

function f6bListing(array $over = []): array
{
    return $over + [
        'title' => '2-bed flat, Barnawa', 'state' => 'KD', 'city' => 'Kaduna', 'neighborhood' => 'Barnawa GRA',
        'street_address' => '12 Kachia Road', 'bedrooms' => 2, 'rent_minor' => 120_000_000,
        'agency_fee_minor' => 0, 'legal_fee_minor' => 0, 'caution_minor' => 0,
    ];
}

test('verified.role is landlord when the landlord listed the flat', function (): void {
    [$landlord] = f6Landlord();
    Sanctum::actingAs($landlord);
    $this->postJson('/api/v1/verifications/property/meter', ['disco' => 'kaduna-electric', 'meter_number' => '041122334455'])->assertOk();
    $id = $this->postJson('/api/v1/listings', f6bListing())->assertCreated()->json('data.id');

    $this->getJson("/api/v1/listings/{$id}")->assertOk()->assertJsonPath('data.verified.role', 'landlord');
});

test('verified.role is agent when a linked agent listed it for a fee', function (): void {
    [$landlord, $carrier] = f6Landlord('agent');
    Sanctum::actingAs($landlord);
    $this->postJson('/api/v1/verifications/property/meter', ['disco' => 'kaduna-electric', 'meter_number' => '041122334455'])->assertOk();
    Sanctum::actingAs($carrier);
    $id = $this->postJson('/api/v1/listings', f6bListing(['landlord_phone' => $landlord->phone, 'agency_fee_minor' => 12_000_000]))->assertCreated()->json('data.id');

    $this->getJson("/api/v1/listings/{$id}")->assertOk()
        ->assertJsonPath('data.verified.role', 'agent')->assertJsonPath('data.verified.landlord_name', $landlord->name);
});

test('verified.role is caretaker when a linked carrier listed it at no fee', function (): void {
    [$landlord, $carrier] = f6Landlord();
    Sanctum::actingAs($landlord);
    $this->postJson('/api/v1/verifications/property/meter', ['disco' => 'kaduna-electric', 'meter_number' => '041122334455'])->assertOk();
    Sanctum::actingAs($carrier);
    $id = $this->postJson('/api/v1/listings', f6bListing(['landlord_phone' => $landlord->phone]))->assertCreated()->json('data.id');

    $this->getJson("/api/v1/listings/{$id}")->assertOk()->assertJsonPath('data.verified.role', 'caretaker');
});

test('verified.role is null on an invite for a paste, where nobody listed a flat', function (): void {
    [$landlord] = f6Landlord();
    Sanctum::actingAs($landlord);
    $this->postJson('/api/v1/verifications/property/meter', ['disco' => 'kaduna-electric', 'meter_number' => '041122334455'])->assertOk();

    $invite = $this->postJson('/api/v1/listings/import', ['raw_text' => 'Rent ₦1,200,000 per year. Barnawa GRA, Kaduna'])->assertOk()->json('data.invite');
    expect($invite['verified'])->toHaveKey('role')->and($invite['verified']['role'])->toBeNull();
});

test('every next_action label fits a 390 px chip (24 characters or fewer)', function (): void {
    $source = (string) file_get_contents(app_path('Services/Lettings/LettingNextAction.php'));
    preg_match_all("/\\['((?:[^'\\\\]|\\\\.)*)', (?:'[a-z_]+'|null)\\]/", $source, $m);
    $labels = array_map(fn (string $s) => stripslashes($s), $m[1]);

    expect(count($labels))->toBeGreaterThan(18);
    foreach ($labels as $label) {
        expect(mb_strlen($label))->toBeLessThanOrEqual(24, $label);
    }
});

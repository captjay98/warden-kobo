<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use WardenKobo\Auth\WkUser;
use WardenKobo\Workspace\Workspace;

// Fix 4: persisted settings and real media uploads (evidence photo, utility bill, live video).

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    $this->workspace = Workspace::live();
});

function f4Member(string $name): WkUser
{
    return WkUser::forceCreate([
        'name' => $name, 'email' => strtolower($name).'-'.uniqid().'@maigida.test', 'password' => 'x',
        'kind' => 'member', 'phone' => '+23480'.str_pad((string) random_int(10_000_000, 99_999_999), 8, '0', STR_PAD_LEFT),
        'phone_verified_at' => now(), 'workspace_id' => Workspace::live()->id,
    ]);
}

function f4Upload(string $purpose, UploadedFile $file, array $extra = []): TestResponse
{
    return test()->post('/api/v1/media', ['purpose' => $purpose, 'file' => $file] + $extra, ['Accept' => 'application/json']);
}

test('settings persist the renewal toggle and haptics, and /me returns them', function (): void {
    $user = f4Member('Tenant');
    Sanctum::actingAs($user);

    $this->getJson('/api/v1/me')->assertOk()
        ->assertJsonPath('data.user.settings', ['renewal_reminder' => true, 'haptics' => true]);

    $this->patchJson('/api/v1/settings', ['renewal_reminder' => false, 'haptics' => false])->assertOk()
        ->assertJsonPath('data.user.settings.renewal_reminder', false);
    $this->patchJson('/api/v1/settings', ['name' => 'Tenant Two'])->assertOk(); // a name-only save leaves the toggles alone

    $this->getJson('/api/v1/me')->assertJsonPath('data.user.settings', ['renewal_reminder' => false, 'haptics' => false]);
    $this->patchJson('/api/v1/settings', ['renewal_reminder' => 'maybe'])->assertStatus(422);
});

test('an upload is stored under a random key, size and type limited, and only its owner can attach it', function (): void {
    $owner = f4Member('Owner');
    Sanctum::actingAs($owner);

    $res = f4Upload('dispute_evidence', UploadedFile::fake()->image('door.jpg'))->assertCreated()
        ->assertJsonPath('data.kind', 'photo')->assertJsonPath('data.purpose', 'dispute_evidence');
    $key = (string) $res->json('data.key');
    expect($key)->toMatch('#^media/dispute_evidence/\d+/[A-Za-z0-9]{40}\.jpg$#');
    Storage::disk('local')->assertExists($key);

    // Wrong type for the purpose, wrong type altogether, and too big are refused.
    f4Upload('utility_bill', UploadedFile::fake()->create('v.mp4', 10, 'video/mp4'))->assertStatus(422);
    f4Upload('dispute_evidence', UploadedFile::fake()->create('x.exe', 10, 'application/x-msdownload'))->assertStatus(422);
    f4Upload('utility_bill', UploadedFile::fake()->image('big.jpg')->size(9000))->assertStatus(422);

    f4Upload('live_video', UploadedFile::fake()->create('huge.mp4', 52_000, 'video/mp4'), ['capture_source' => 'live_camera', 'lat' => 10.5, 'lng' => 7.4])->assertStatus(422);

    // Someone else cannot attach it as evidence.
    $lettingRef = 'NOPE';
    Sanctum::actingAs(f4Member('Other'));
    $this->postJson("/api/v1/lettings/{$lettingRef}/disputes", ['evidence' => [['type' => 'photo', 'key' => $key]]])->assertStatus(404);
    $this->postJson('/api/v1/verifications/property/bill', billBody($key))->assertStatus(422);
});

function billBody(string $key): array
{
    return ['media_key' => $key, 'state' => 'KD', 'lga' => 'Kaduna North', 'street_address' => '12 Kachia Road',
        'meta' => ['bill_date' => '2026-11-01', 'owner_name' => 'A', 'address' => 'x']];
}

test('a bill must be uploaded as a utility_bill by the same member before it can be attached', function (): void {
    $user = f4Member('Landlord');
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/verifications/property/bill', billBody('bills/made-up.png'))->assertStatus(422);

    $photo = f4Upload('dispute_evidence', UploadedFile::fake()->image('p.png'))->json('data.key');
    $this->postJson('/api/v1/verifications/property/bill', billBody($photo))->assertStatus(422); // wrong purpose

    $bill = f4Upload('utility_bill', UploadedFile::fake()->image('b.png'))->assertCreated()->json('data.key');
    $this->postJson('/api/v1/verifications/property/bill', billBody($bill))->assertOk()
        ->assertJsonPath('data.proof_type', 'utility_bill');
});

test('live video needs live_camera and GPS at upload, is recorded as claimed, and must match the verify call', function (): void {
    $user = f4Member('Landlord');
    Sanctum::actingAs($user);
    $video = fn () => UploadedFile::fake()->create('walk.mp4', 500, 'video/mp4');

    f4Upload('live_video', $video())->assertStatus(422);                                             // no claim at all
    f4Upload('live_video', $video(), ['capture_source' => 'gallery', 'lat' => 10.5, 'lng' => 7.4])->assertStatus(422);
    f4Upload('live_video', $video(), ['capture_source' => 'live_camera'])->assertStatus(422);        // no GPS

    $key = f4Upload('live_video', $video(), ['capture_source' => 'live_camera', 'lat' => 10.5222, 'lng' => 7.4383])
        ->assertCreated()->assertJsonPath('data.claimed.capture_source', 'live_camera')->json('data.key');
    $row = DB::table('media_uploads')->where('key', $key)->first();
    expect($row->claimed_capture_source)->toBe('live_camera')->and((float) $row->claimed_lat)->toBe(10.5222);

    $body = ['media_key' => $key, 'capture_source' => 'live_camera', 'lat' => 10.5222, 'lng' => 7.4383,
        'state' => 'KD', 'lga' => 'Kaduna North', 'street_address' => '12 Kachia Road'];

    // The verify call cannot claim something the upload did not.
    $this->postJson('/api/v1/verifications/property/live-video', ['lat' => 10.6] + $body)->assertStatus(422);
    $this->postJson('/api/v1/verifications/property/live-video', $body)->assertOk()
        ->assertJsonPath('data.proof_type', 'live_video')->assertJsonPath('data.capture_basis', 'client_claim');
});

test('an arrival video carries no location, takes video files up to 50 MB and keeps nothing the phone claims', function (): void {
    Sanctum::actingAs(f4Member('Carrier'));
    $video = fn (int $kb = 500, string $mime = 'video/mp4') => UploadedFile::fake()->create('keys.mp4', $kb, $mime);

    // Location or a capture claim, of any kind, is refused.
    f4Upload('arrival_video', $video(), ['lat' => 10.5])->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_ERROR')->assertJsonStructure(['error' => ['fields' => ['lat']]]);
    f4Upload('arrival_video', $video(), ['lng' => 7.4])->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_ERROR')->assertJsonStructure(['error' => ['fields' => ['lng']]]);
    f4Upload('arrival_video', $video(), ['capture_source' => 'live_camera'])->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_ERROR')->assertJsonStructure(['error' => ['fields' => ['capture_source']]]);
    // Size and type: a photo, a PDF and a video over the cap are refused; one at the cap is stored.
    f4Upload('arrival_video', UploadedFile::fake()->image('door.jpg'))->assertStatus(422);
    f4Upload('arrival_video', UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'))->assertStatus(422);
    f4Upload('arrival_video', $video(51_201))->assertStatus(422);

    $res = f4Upload('arrival_video', $video(51_200))->assertCreated()
        ->assertJsonPath('data.kind', 'video')->assertJsonPath('data.purpose', 'arrival_video')->assertJsonMissingPath('data.claimed');
    $key = (string) $res->json('data.key');
    expect($key)->toMatch('#^media/arrival_video/\d+/[A-Za-z0-9]{40}\.mp4$#');
    $row = DB::table('media_uploads')->where('key', $key)->first();
    expect($row->claimed_capture_source)->toBeNull()->and($row->claimed_lat)->toBeNull()->and($row->claimed_lng)->toBeNull();

    // The live video rules are unchanged: it still needs its claim.
    f4Upload('live_video', $video())->assertStatus(422);
});

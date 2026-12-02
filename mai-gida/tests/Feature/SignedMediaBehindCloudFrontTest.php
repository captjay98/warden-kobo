<?php

declare(strict_types=1);

use App\Models\MediaUpload;
use App\Services\Media\MediaStore;
use App\Services\Media\MediaUrls;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use WardenKobo\Auth\WkUser;
use WardenKobo\Workspace\Workspace;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    Workspace::live();
});

/**
 * M4.3 live finding: CloudFront reaches the Lambda Function URL, so the request Host is the function's, and the viewer's host
 * only arrives in X-Forwarded-Host. A signed media link is signed for the viewer's host, so it validates only when that header is
 * trusted. Without it every listing photo answered 403 on the live site.
 */
test('a signed media link validates when the viewer host arrives in X-Forwarded-Host', function (): void {
    $res = $this->postJson('/api/v1/auth/register', ['name' => 'Photo Owner', 'phone' => '+23480'.random_int(10_000_000, 99_999_999), 'password' => 'correct-horse-staple'])->assertCreated();
    $user = WkUser::query()->findOrFail($res->json('data.user.id'));
    $key = mediaKeyFor($user, 'listing_photo');
    $upload = MediaUpload::query()->where('key', $key)->firstOrFail();
    Storage::fake(MediaStore::disk());
    Storage::disk(MediaStore::disk())->put($key, 'jpeg-bytes');
    $upload->forceFill(['attached_at' => now()])->save();

    URL::forceRootUrl('https://viewer.example');
    URL::forceScheme('https');
    $signed = app(MediaUrls::class)->for($upload);
    URL::forceRootUrl(null);

    expect($signed)->toStartWith('https://viewer.example/');
    $path = substr($signed, strlen('https://viewer.example'));
    $res = $this->call('GET', 'https://function.example'.$path, [], [], [], [
        'HTTP_X_FORWARDED_HOST' => 'viewer.example',
        'HTTP_X_FORWARDED_PROTO' => 'https',
    ]);

    expect($res->getStatusCode())->toBe(200);
});

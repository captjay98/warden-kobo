<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use WardenKobo\Files\ProofDisk;

// 10.6c (R14.3, R28.3): proof photos live on the configured private disk. Local by default, S3 on the deploy.
// Live they are shown only through presigned URLs of at most 5 minutes; the app's own signed route still guards the way in.

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('s3');
});

it('uses the local disk unless the deploy says otherwise', function () {
    expect(ProofDisk::name())->toBe('local')->and(ProofDisk::isRemote())->toBeFalse();
});

it('stores the file under the given directory with a random name on the configured disk', function () {
    config(['warden-kobo.files.proofs_disk' => 's3']);

    $path = ProofDisk::store(UploadedFile::fake()->image('ticket.jpg', 40, 30), 'proofs/ws7');

    expect($path)->toMatch('#^proofs/ws7/[A-Za-z0-9]{40}\.jpe?g$#');
    Storage::disk('s3')->assertExists($path);
    Storage::disk('local')->assertMissing($path);
    expect(ProofDisk::isRemote())->toBeTrue();
});

it('streams a local file privately, never cached', function () {
    Storage::disk('local')->put('proofs/ws1/a.png', 'png-bytes');

    $response = ProofDisk::response('proofs/ws1/a.png');

    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('redirects to a presigned URL that lasts at most five minutes on S3', function () {
    config(['warden-kobo.files.proofs_disk' => 's3']);
    Storage::disk('s3')->put('proofs/ws1/a.png', 'png-bytes');
    $seen = [];
    Storage::disk('s3')->buildTemporaryUrlsUsing(function (string $path, $expiration) use (&$seen): string {
        $seen = ['path' => $path, 'expiration' => $expiration];

        return 'https://bucket.s3.amazonaws.com/'.$path.'?X-Amz-Signature=abc';
    });

    $response = ProofDisk::response('proofs/ws1/a.png');

    expect($response->getStatusCode())->toBe(302)
        ->and($response->headers->get('Location'))->toBe('https://bucket.s3.amazonaws.com/proofs/ws1/a.png?X-Amz-Signature=abc')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($seen['path'])->toBe('proofs/ws1/a.png');
    $minutes = now()->diffInSeconds($seen['expiration']) / 60;
    expect($minutes)->toBeLessThanOrEqual(5.0)->toBeGreaterThan(0.0);
});

it('answers not found for a missing file on either disk', function (string $disk) {
    config(['warden-kobo.files.proofs_disk' => $disk]);

    expect(fn () => ProofDisk::response('proofs/ws1/missing.png'))->toThrow(NotFoundHttpException::class);
})->with(['local', 's3']);

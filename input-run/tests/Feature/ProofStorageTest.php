<?php

declare(strict_types=1);

use App\Livewire\MillDispatch;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\Support\Orders;
use Tests\Support\Judge;
use WardenKobo\Workspace\CurrentWorkspace;

// 10.6c (R14.3, R28.3, R28.4): on the deploy the proofs disk is S3. Photos are stored there and shown through a presigned URL of
// at most 5 minutes behind the app's own signed route; uploads are single files; local stays the default.

uses(DatabaseMigrations::class);

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('s3');
    config(['warden-kobo.files.proofs_disk' => 's3']);
});
afterEach(fn () => CurrentWorkspace::clear());

function irDispatchOnS3(): array
{
    $judge = Judge::make();
    $d = Orders::funded($judge);
    Livewire::actingAs($judge)->test(MillDispatch::class, ['ref' => $d['draft']->ref])
        ->set('photo', UploadedFile::fake()->image('ticket.jpg', 400, 300)->size(300))
        ->set('sealed', true)->set('carrier_phone', '08012345678')->call('submit')->assertHasNoErrors();

    return [$judge, (int) DB::table('escrow_proofs')->value('id'), (string) json_decode((string) DB::table('escrow_proofs')->value('meta'), true)['photo_path']];
}

it('stores the dispatch photo on the configured proofs disk, not on local', function () {
    [, , $path] = irDispatchOnS3();

    Storage::disk('s3')->assertExists($path);
    Storage::disk('local')->assertMissing($path);
    expect($path)->toStartWith('proofs/ws');
});

it('still refuses an unsigned request and another workspace, and redirects to a presigned URL of at most 5 minutes', function () {
    [$judge, $id, $path] = irDispatchOnS3();
    $expiry = null;
    Storage::disk('s3')->buildTemporaryUrlsUsing(function (string $p, $expiration) use (&$expiry): string {
        $expiry = $expiration;

        return 'https://example-bucket.s3.amazonaws.com/'.$p.'?X-Amz-Signature=x';
    });
    CurrentWorkspace::clear();

    $signed = URL::temporarySignedRoute('proofs.photo', now()->addMinutes(10), ['proof' => $id]);
    $this->actingAs($judge)->get(route('proofs.photo', ['proof' => $id]))->assertForbidden();
    $this->actingAs(Judge::make('Other'))->get($signed)->assertNotFound();
    $this->actingAs($judge)->get($signed)->assertRedirect('https://example-bucket.s3.amazonaws.com/'.$path.'?X-Amz-Signature=x');
    expect(now()->diffInSeconds($expiry))->toBeLessThanOrEqual(300);
});

it('keeps the 5 MB and JPEG/PNG rules on S3', function () {
    $judge = Judge::make();
    $d = Orders::funded($judge);

    foreach ([UploadedFile::fake()->create('t.pdf', 100, 'application/pdf'), UploadedFile::fake()->image('t.jpg')->size(5121)] as $file) {
        Livewire::actingAs($judge)->test(MillDispatch::class, ['ref' => $d['draft']->ref])
            ->set('photo', $file)->set('sealed', true)->set('carrier_phone', '08012345678')->call('submit')->assertHasErrors('photo');
    }
    expect(DB::table('escrow_proofs')->count())->toBe(0);
});

it('uses the S3 disk for Livewire temporary uploads when the deploy sets it', function () {
    $config = (function (): array {
        $_SERVER['LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'] = 's3';
        try {
            return require config_path('livewire.php');
        } finally {
            unset($_SERVER['LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK']);
        }
    })();

    expect($config['temporary_file_upload']['disk'])->toBe('s3')
        ->and($config['temporary_file_upload']['rules'])->toContain('max:5120')
        ->and($config['temporary_file_upload']['directory'])->toBe('livewire-tmp');
});

it('has no file input that takes several files', function () {
    // The app's views and the package's (the file picker lives there); at least one file input must be found.
    $seen = 0;
    $files = [];
    foreach ([resource_path('views'), base_path('vendor/warden-kobo/warden-kobo/resources/views')] as $dir) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir)) as $f) {
            $files[] = $f;
        }
    }
    foreach ($files as $file) {
        if (! str_ends_with((string) $file, '.blade.php')) {
            continue;
        }
        $html = (string) file_get_contents((string) $file);
        if (preg_match_all('/<input[^>]*type="file"[^>]*>/i', $html, $m)) {
            foreach ($m[0] as $tag) {
                $seen++;
                expect($tag)->not->toMatch('/\bmultiple\b/', $file.' has a multiple file input');
            }
        }
    }
    expect($seen)->toBeGreaterThan(0);
});

it('defaults to the local disk', function () {
    config(['warden-kobo.files.proofs_disk' => 'local']);

    expect(\WardenKobo\Files\ProofDisk::isRemote())->toBeFalse();
});

it('the proof photo input is the shared file-picker button, not the browser default', function () {
    $view = (string) file_get_contents(resource_path('views/livewire/'.(is_file(resource_path('views/livewire/dispatch-proof.blade.php')) ? 'dispatch-proof' : 'mill-dispatch').'.blade.php'));
    expect($view)->toContain('<x-wk::file-picker')->not->toContain('type="file"')
        ->and((string) file_get_contents(public_path('css/app.css')))->toContain('.wk-file__button')->toContain('.wk-file__input:focus-visible');
});

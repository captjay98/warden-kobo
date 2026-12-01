<?php

declare(strict_types=1);

use App\Models\Letting;
use App\Services\Disputes\DisputeEvidence;
use App\Services\Handover\ReceiptService;
use Illuminate\Support\Facades\Storage;

// Deploy blocker (b): the receipt and the dispute evidence manifest live on a configurable disk
// (`local` by default, `s3` on Lambda, where the filesystem is read-only and per-invocation).

function cdLetting(string $ref = 'MG-CD-1'): Letting
{
    return (new Letting)->forceFill(['ref' => $ref]);
}

test('both disks default to local', function (): void {
    expect(DisputeEvidence::disk())->toBe('local')
        ->and(ReceiptService::disk())->toBe('local')
        ->and(config('mai-gida.receipts.disk'))->toBe('local')
        ->and(config('mai-gida.disputes.disk'))->toBe('local');
});

test('dispute evidence manifest and reasons use the default disk when nothing is configured', function (): void {
    Storage::fake('local');
    Storage::fake('s3');
    $store = new DisputeEvidence;

    $store->record(cdLetting(), [['type' => 'photo', 'key' => 'media/dispute_evidence/1/a.jpg']]);
    $store->recordReasons(cdLetting(), ['keys_do_not_open']);

    Storage::disk('local')->assertExists('disputes/MG-CD-1.json');
    Storage::disk('local')->assertExists('disputes/MG-CD-1.reasons.json');
    Storage::disk('s3')->assertMissing('disputes/MG-CD-1.json');
});

test('dispute evidence is written to and read from the configured disk', function (): void {
    config(['mai-gida.disputes.disk' => 's3']);
    Storage::fake('local');
    Storage::fake('s3');
    $store = new DisputeEvidence;

    $store->record(cdLetting(), [['type' => 'video', 'key' => 'media/live_video/1/v.mp4']]);
    $store->recordReasons(cdLetting(), ['keys_do_not_open']);

    Storage::disk('s3')->assertExists('disputes/MG-CD-1.json');
    Storage::disk('s3')->assertExists('disputes/MG-CD-1.reasons.json');
    Storage::disk('local')->assertMissing('disputes/MG-CD-1.json');
    Storage::disk('local')->assertMissing('disputes/MG-CD-1.reasons.json');
    expect($store->exists(cdLetting()))->toBeTrue()
        ->and($store->for(cdLetting()))->toBe([['type' => 'video', 'key' => 'media/live_video/1/v.mp4']])
        ->and($store->reasonsFor(cdLetting()))->toBe(['keys_do_not_open']);
});

test('a stored receipt is read from the configured receipt disk only', function (): void {
    config(['mai-gida.receipts.disk' => 's3']);
    Storage::fake('local');
    Storage::fake('s3');
    $letting = cdLetting()->forceFill(['receipt_pdf_key' => 'receipts/MG-CD-1.pdf']);
    $service = app(ReceiptService::class);

    expect($service->stored($letting))->toBeNull();

    Storage::disk('local')->put('receipts/MG-CD-1.pdf', 'WRONG-DISK');
    expect($service->stored($letting))->toBeNull();

    Storage::disk('s3')->put('receipts/MG-CD-1.pdf', '%PDF-s3');
    expect($service->stored($letting))->toBe('%PDF-s3');
});

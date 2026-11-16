<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use WardenKobo\Workspace\Engine;

/** A dispatch photo, only through a signed URL and only inside the signed-in judge's workspace (design 10). */
final class ProofPhotoController
{
    public function __invoke(int $proof, Engine $engine): StreamedResponse
    {
        $row = $engine->proofs()->find($proof);
        $path = $row['meta']['photo_path'] ?? null;
        abort_if(! is_string($path) || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store']);
    }
}

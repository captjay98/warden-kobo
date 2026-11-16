<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\Response;
use WardenKobo\Files\ProofDisk;
use WardenKobo\Workspace\Engine;

/** A dispatch photo, only through a signed URL and only inside the signed-in judge's workspace (design 10). */
final class ProofPhotoController
{
    public function __invoke(int $proof, Engine $engine): Response
    {
        $row = $engine->proofs()->find($proof);
        $path = $row['meta']['photo_path'] ?? null;
        abort_if(! is_string($path), 404);

        // Local: streamed. S3: a presigned URL of at most 5 minutes (R28.3).
        return ProofDisk::response($path);
    }
}

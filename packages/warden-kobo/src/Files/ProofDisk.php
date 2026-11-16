<?php

declare(strict_types=1);

namespace WardenKobo\Files;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Where proof photos live (R14.3, R28.3). The disk comes from configuration: `local` on a laptop and in tests, `s3` on the deploy.
 * Remote photos are shown through a presigned URL that lasts at most five minutes; the app's own signed route is still the way in.
 */
final class ProofDisk
{
    /** R28.3: a presigned photo URL never lasts longer than this. */
    public const URL_MINUTES = 5;

    public static function name(): string
    {
        $name = (string) config('warden-kobo.files.proofs_disk', 'local');

        return $name === '' ? 'local' : $name;
    }

    public static function isRemote(): bool
    {
        return config('filesystems.disks.'.self::name().'.driver') === 's3';
    }

    /** Stores the upload under `$directory` with an unguessable name and returns the path on the disk. */
    public static function store(UploadedFile $file, string $directory): string
    {
        $path = $file->storeAs($directory, Str::random(40).'.'.$file->extension(), self::name());
        if (! is_string($path)) {
            throw new \RuntimeException('The proof photo could not be stored.');
        }

        return $path;
    }

    /** The photo as a response: streamed from a local disk, or a redirect to a short-lived presigned URL. */
    public static function response(string $path): Response
    {
        $disk = Storage::disk(self::name());
        if (! $disk->exists($path)) {
            throw new NotFoundHttpException();
        }
        $headers = ['Cache-Control' => 'private, no-store'];
        if (self::isRemote()) {
            return new \Illuminate\Http\RedirectResponse($disk->temporaryUrl($path, now()->addMinutes(self::URL_MINUTES)), 302, $headers);
        }

        return $disk->response($path, null, $headers);
    }
}

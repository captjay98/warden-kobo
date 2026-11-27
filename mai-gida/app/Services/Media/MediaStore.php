<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\MediaUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;

/**
 * Uploads behind the evidence photo, the utility bill and the live video (MG-R4.2, R7.4). A file is stored on the app's own
 * disk under a random key the client cannot guess, and a `media_uploads` row ties it to the member who sent it and the
 * purpose it was sent for. A key can be attached only by that member, only for that purpose, and only once.
 *
 * A live video's capture source and GPS are the phone's own claim. They are stored as `claimed_*`, are never proof, and the
 * later verification call must repeat the same claim.
 *
 * shortcut: no virus scan and no video-length check (no ffprobe on the host); add both before real money rides on a proof.
 */
final class MediaStore
{
    public const PURPOSES = ['dispute_evidence', 'utility_bill', 'live_video'];

    public const LIVE_CAPTURE_SOURCE = 'live_camera';

    private const PHOTO = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/heic' => 'heic'];

    private const VIDEO = ['video/mp4' => 'mp4', 'video/quicktime' => 'mov', 'video/webm' => 'webm'];

    /** Allowed mime types per purpose, and the size cap in kilobytes. */
    private const RULES = [
        'dispute_evidence' => ['mimes' => self::PHOTO + self::VIDEO, 'max_kb' => 51_200],
        'utility_bill' => ['mimes' => self::PHOTO + ['application/pdf' => 'pdf'], 'max_kb' => 8_192],
        'live_video' => ['mimes' => self::VIDEO, 'max_kb' => 51_200],
    ];

    public static function disk(): string
    {
        return (string) config('mai-gida.media.disk', 'local');
    }

    /** Per-purpose validation rules for the upload request. @return list<string> */
    public static function fileRules(string $purpose): array
    {
        $rule = self::RULES[$purpose] ?? self::RULES['dispute_evidence'];

        return ['required', 'file', 'max:'.$rule['max_kb'], 'mimetypes:'.implode(',', array_keys($rule['mimes']))];
    }

    /**
     * @param  array{capture_source?: string|null, lat?: float|int|string|null, lng?: float|int|string|null}  $claim
     */
    public function store(WkUser $user, string $purpose, UploadedFile $file, array $claim = []): MediaUpload
    {
        $mime = (string) $file->getMimeType();
        $ext = self::RULES[$purpose]['mimes'][$mime] ?? null;
        if ($ext === null) {
            throw ValidationException::withMessages(['file' => 'That file type is not accepted here.']);
        }

        $key = sprintf('media/%s/%d/%s.%s', $purpose, (int) $user->id, Str::random(40), $ext);
        Storage::disk(self::disk())->putFileAs(dirname($key), $file, basename($key));

        $now = Clocks::forWorkspace((int) $user->workspace_id)->now();

        return MediaUpload::query()->create([
            'workspace_id' => (int) $user->workspace_id,
            'user_id' => (int) $user->id,
            'purpose' => $purpose,
            'kind' => isset(self::PHOTO[$mime]) ? 'photo' : (isset(self::VIDEO[$mime]) ? 'video' : 'document'),
            'key' => $key,
            'mime' => $mime,
            'size_bytes' => (int) $file->getSize(),
            'claimed_capture_source' => $purpose === 'live_video' ? ($claim['capture_source'] ?? null) : null,
            'claimed_lat' => $purpose === 'live_video' ? ($claim['lat'] ?? null) : null,
            'claimed_lng' => $purpose === 'live_video' ? ($claim['lng'] ?? null) : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Checks that `$key` is this member's own upload for `$purpose` and not yet attached, and returns it. The caller
     * attaches it with `markAttached` once its own checks pass, so a refused attempt leaves the upload usable.
     */
    public function owned(WkUser $user, string $key, string $purpose, ?string $field = 'media_key'): MediaUpload
    {
        $upload = MediaUpload::query()->where('key', $key)->where('user_id', (int) $user->id)->where('purpose', $purpose)->first();
        if ($upload === null || $upload->attached_at !== null) {
            throw ValidationException::withMessages([$field ?? 'media_key' => 'Upload the file first, then attach it. This file is not yours to attach, or it was already used.']);
        }

        return $upload;
    }

    public function markAttached(MediaUpload $upload, WkUser $user): void
    {
        $upload->forceFill(['attached_at' => Clocks::forWorkspace((int) $user->workspace_id)->now()])->save();
    }
}

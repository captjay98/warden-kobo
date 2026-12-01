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
    public const PURPOSES = ['dispute_evidence', 'utility_bill', 'live_video', 'listing_photo', 'dispute_attachment', 'arrival_photo', 'arrival_video'];

    public const LIVE_CAPTURE_SOURCE = 'live_camera';

    private const PHOTO = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/heic' => 'heic'];

    private const VIDEO = ['video/mp4' => 'mp4', 'video/quicktime' => 'mov', 'video/webm' => 'webm'];

    /** A listing photo is JPEG, PNG or WebP only: no HEIC, because the server re-encodes it. */
    private const LISTING_PHOTO = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** Allowed mime types per purpose, and the size cap in kilobytes. */
    private const RULES = [
        'dispute_evidence' => ['mimes' => self::PHOTO + self::VIDEO, 'max_kb' => 51_200],
        'utility_bill' => ['mimes' => self::PHOTO + ['application/pdf' => 'pdf'], 'max_kb' => 8_192],
        'live_video' => ['mimes' => self::VIDEO, 'max_kb' => 51_200],
        'arrival_photo' => ['mimes' => self::PHOTO, 'max_kb' => 10_240],
        'arrival_video' => ['mimes' => self::VIDEO, 'max_kb' => 51_200],
        'listing_photo' => ['mimes' => self::LISTING_PHOTO, 'max_kb' => 0],
        'dispute_attachment' => ['mimes' => self::LISTING_PHOTO + ['image/heic' => 'heic'] + self::VIDEO + ['application/pdf' => 'pdf'], 'max_kb' => 0],
    ];

    public static function disk(): string
    {
        return (string) config('mai-gida.media.disk', 'local');
    }

    /** Per-purpose validation rules for the upload request. @return list<string> */
    public static function fileRules(string $purpose): array
    {
        $rule = self::RULES[$purpose] ?? self::RULES['dispute_evidence'];
        $maxKb = match ($purpose) {
            'listing_photo' => intdiv((int) config('mai-gida.media.listing_photo.max_bytes'), 1024),
            'dispute_attachment' => intdiv(max((array) config('mai-gida.media.dispute_attachment.max_bytes')), 1024),
            default => $rule['max_kb'],
        };

        return ['required', 'file', 'max:'.$maxKb, 'mimetypes:'.implode(',', array_keys($rule['mimes']))];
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

        $kind = isset(self::PHOTO[$mime]) ? 'photo' : (isset(self::VIDEO[$mime]) ? 'video' : 'document');
        $width = $height = $name = null;
        $bytes = null;
        if ($purpose === 'listing_photo') {
            ['bytes' => $bytes, 'width' => $width, 'height' => $height] = (new ImageSanitizer)->clean($file->getRealPath(), $mime);
            $this->assertListingPhotoQuota($user, strlen($bytes));
        } elseif ($purpose === 'dispute_attachment') {
            $limit = (int) config('mai-gida.media.dispute_attachment.max_bytes.'.($kind === 'document' ? 'pdf' : $kind));
            if ((int) $file->getSize() > $limit) {
                throw ValidationException::withMessages(['file' => sprintf('That %s is over the %d MB limit.', $kind === 'document' ? 'PDF' : $kind, intdiv($limit, 1_048_576))]);
            }
            $name = $this->displayName((string) $file->getClientOriginalName(), self::RULES[$purpose]['mimes'][$mime]);
        }

        $key = sprintf('media/%s/%d/%s.%s', $purpose, (int) $user->id, Str::random(40), $ext);
        $disk = Storage::disk(self::disk());
        $bytes === null ? $disk->putFileAs(dirname($key), $file, basename($key)) : $disk->put($key, $bytes);

        $now = Clocks::forWorkspace((int) $user->workspace_id)->now();

        return MediaUpload::query()->create([
            'workspace_id' => (int) $user->workspace_id,
            'user_id' => (int) $user->id,
            'purpose' => $purpose,
            'kind' => $kind,
            'key' => $key,
            'mime' => $mime,
            'size_bytes' => $bytes === null ? (int) $file->getSize() : strlen($bytes),
            'width' => $width,
            'height' => $height,
            'original_name' => $name,
            'claimed_capture_source' => $purpose === 'live_video' ? ($claim['capture_source'] ?? null) : null,
            'claimed_lat' => $purpose === 'live_video' ? ($claim['lat'] ?? null) : null,
            'claimed_lng' => $purpose === 'live_video' ? ($claim['lng'] ?? null) : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /** What the member's listing photos already take up, plus `$more`, must stay inside their quota. */
    private function assertListingPhotoQuota(WkUser $user, int $more): void
    {
        $quota = (int) config('mai-gida.media.listing_photo.quota_bytes');
        $used = (int) MediaUpload::query()->where('user_id', (int) $user->id)->where('purpose', 'listing_photo')->sum('size_bytes');
        if ($used + $more > $quota) {
            throw ValidationException::withMessages(['file' => sprintf('Your photo storage is full (%d MB). Remove a photo you no longer need, then try again.', intdiv($quota, 1_048_576))]);
        }
    }

    /** A display name for a file: no path, no markup, no control characters, at most 100 characters, a safe extension. */
    private function displayName(string $original, string $ext): string
    {
        $base = pathinfo(str_replace('\\', '/', $original), PATHINFO_FILENAME);
        $base = trim((string) preg_replace('/[^\p{L}\p{N} ._-]+/u', '', strip_tags($base)));

        return mb_substr($base === '' ? 'file' : $base, 0, 100).'.'.$ext;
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

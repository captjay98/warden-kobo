<?php

declare(strict_types=1);

namespace App\Services\Disputes;

use App\Models\Letting;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * The photo/video evidence a tenant attaches to a dispute (MG-R7.4). The media itself is uploaded by
 * the API layer (M2.3) and referenced by key; this store keeps the manifest of keys, one per letting,
 * on the app's own disk — the design gives disputes no table, and the evidence is never money.
 */
final class DisputeEvidence
{
    /** The disk the manifest lives on: config `mai-gida.disputes.disk` (`local` by default, `s3` on Lambda). */
    public static function disk(): string
    {
        return (string) config('mai-gida.disputes.disk', 'local');
    }

    private const DIR = 'disputes';

    /**
     * @param  list<array{type: string, key: string}>  $items
     * @return list<array{type: string, key: string}> the stored manifest
     */
    public function record(Letting $letting, array $items): array
    {
        $manifest = [];
        foreach ($items as $item) {
            $type = is_array($item) ? (string) ($item['type'] ?? '') : '';
            $key = is_array($item) ? (string) ($item['key'] ?? '') : '';
            if (! in_array($type, ['photo', 'video'], true) || trim($key) === '') {
                throw new InvalidArgumentException('Dispute evidence is a photo or video with a media key.');
            }
            $manifest[] = ['type' => $type, 'key' => $key];
        }

        Storage::disk(self::disk())->put($this->path($letting), json_encode($manifest, JSON_THROW_ON_ERROR));

        return $manifest;
    }

    /** @return list<array{type: string, key: string}> */
    public function for(Letting $letting): array
    {
        if (! $this->exists($letting)) {
            return [];
        }

        /** @var list<array{type: string, key: string}> $manifest */
        $manifest = json_decode((string) Storage::disk(self::disk())->get($this->path($letting)), true, 512, JSON_THROW_ON_ERROR);

        return $manifest;
    }

    /** @param  list<string>  $reasons */
    public function recordReasons(Letting $letting, array $reasons): void
    {
        $values = array_values(array_unique(array_map(fn (string $r): string => DisputeReason::from($r)->value, $reasons)));

        Storage::disk(self::disk())->put(self::DIR.'/'.$letting->ref.'.reasons.json', json_encode($values, JSON_THROW_ON_ERROR));
    }

    /** @return list<string> */
    public function reasonsFor(Letting $letting): array
    {
        $path = self::DIR.'/'.$letting->ref.'.reasons.json';
        if (! Storage::disk(self::disk())->exists($path)) {
            return [];
        }

        /** @var list<string> $reasons */
        $reasons = json_decode((string) Storage::disk(self::disk())->get($path), true, 512, JSON_THROW_ON_ERROR);

        return $reasons;
    }

    public function exists(Letting $letting): bool
    {
        return Storage::disk(self::disk())->exists($this->path($letting));
    }

    public function path(Letting $letting): string
    {
        return self::DIR.'/'.$letting->ref.'.json';
    }
}

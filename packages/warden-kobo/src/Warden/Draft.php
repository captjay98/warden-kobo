<?php

declare(strict_types=1);

namespace WardenKobo\Warden;

use Carbon\CarbonImmutable;

/** A stored proposal awaiting approval (design 5.1). Immutable snapshot of the warden_drafts row. */
final class Draft
{
    /** @param array<mixed> $payload */
    public function __construct(
        public readonly int $id,
        public readonly int $workspaceId,
        public readonly string $token,
        public readonly array $payload,
        public readonly string $payloadHash,
        public readonly string $proposerRef,
        public readonly CarbonImmutable $expiresAt,
        public readonly ?string $ref = null,
        public readonly string $origin = 'app',
        public readonly ?string $originLabel = null,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace WardenKobo\Warden;

use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\Clock;

/**
 * The approval gate (design 5). This task adds draft(); approve() and execute() follow in 4.5-4.6.
 *
 * shortcut: the workspace is bound at construction, as in Kobo, until the Workspace model lands in 8.1.
 */
final class Warden
{
    public const DRAFT_TTL_HOURS = 24;

    public function __construct(private readonly int $workspaceId, private readonly Clock $clock)
    {
    }

    /**
     * Store a proposal: canonical payload, its SHA-256 hash, a 32-byte random token, expiry 24h from the Clock (R5.1, R5.7, R14.1).
     *
     * @param  array<mixed>  $payload
     *
     * @throws NonCanonicalPayloadException when the payload holds a float or other non-canonical value
     */
    public function draft(array $payload, string $proposerRef): Draft
    {
        $json = Canonical::encode($payload);
        $hash = hash('sha256', $json);
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $now = $this->clock->now();
        $expires = $now->addHours(self::DRAFT_TTL_HOURS);

        $id = (int) DB::table('warden_drafts')->insertGetId([
            'workspace_id' => $this->workspaceId,
            'token' => $token,
            'payload' => $json,
            'payload_hash' => $hash,
            'proposer_ref' => $proposerRef,
            'expires_at' => $expires->toIso8601String(),
            'created_at' => $now->toIso8601String(),
        ]);

        return new Draft($id, $this->workspaceId, $token, $payload, $hash, $proposerRef, $expires);
    }
}

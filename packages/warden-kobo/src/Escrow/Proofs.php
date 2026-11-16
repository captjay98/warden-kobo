<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use WardenKobo\Clock\Clock;

/** Dispatch, arrival and origin proofs (design 3, `escrow_proofs`). Evidence for people; never a condition for money. */
final class Proofs
{
    public const KINDS = ['dispatch', 'arrival', 'origin'];

    public function __construct(private readonly int $workspaceId, private readonly Clock $clock)
    {
    }

    /** @param array<string, mixed> $meta */
    public function record(int $dealId, string $kind, array $meta): int
    {
        if (! in_array($kind, self::KINDS, true)) {
            throw new InvalidArgumentException("Unknown proof kind '{$kind}'.");
        }
        if (! DB::table('escrow_deals')->where('id', $dealId)->where('workspace_id', $this->workspaceId)->exists()) {
            throw new RuntimeException("deal {$dealId} not found in this workspace");
        }

        return (int) DB::table('escrow_proofs')->insertGetId([
            'workspace_id' => $this->workspaceId, 'deal_id' => $dealId, 'kind' => $kind,
            'meta' => json_encode($meta, JSON_THROW_ON_ERROR), 'created_at' => $this->clock->now()->toIso8601String(),
        ]);
    }

    /** @return array{id: int, deal_id: int, kind: string, meta: array<string, mixed>, created_at: string}|null */
    public function find(int $id): ?array
    {
        $row = DB::table('escrow_proofs')->where('id', $id)->where('workspace_id', $this->workspaceId)->first();

        return $row === null ? null : self::shape($row);
    }

    /** @return list<array{id: int, deal_id: int, kind: string, meta: array<string, mixed>, created_at: string}> */
    public function forDeal(int $dealId): array
    {
        return DB::table('escrow_proofs')->where('deal_id', $dealId)->where('workspace_id', $this->workspaceId)->orderBy('id')
            ->get()->map(fn (object $r): array => self::shape($r))->all();
    }

    /** @return array{id: int, deal_id: int, kind: string, meta: array<string, mixed>, created_at: string} */
    private static function shape(object $r): array
    {
        return ['id' => (int) $r->id, 'deal_id' => (int) $r->deal_id, 'kind' => (string) $r->kind, 'meta' => json_decode((string) $r->meta, true) ?? [], 'created_at' => (string) $r->created_at];
    }
}

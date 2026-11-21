<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\Clock;

/**
 * Immutable snapshot of an escrow_deals row. Creation is in `funded` only; transitions belong to Escrow (task 5.3).
 */
final class Deal
{
    public const DISPATCH_DEADLINE_HOURS = 24;

    public function __construct(
        public readonly int $id,
        public readonly int $workspaceId,
        public readonly int $draftId,
        public readonly DealState $state,
        public readonly int $version,
        public readonly ?string $deadlineKind,
        public readonly ?CarbonImmutable $deadlineAt,
        public readonly ?DealWindows $windows = null,
    ) {
    }

    /** Insert a funded deal with a 24h dispatch deadline from the Clock. escrow_deals.draft_id is unique: one deal per draft. */
    public static function createFunded(int $workspaceId, int $draftId, Clock $clock, ?DealWindows $windows = null): self
    {
        $now = $clock->now();
        $deadline = $now->addHours(DealWindows::hoursFor($windows, 'dispatch'));

        $id = (int) DB::table('escrow_deals')->insertGetId([
            'workspace_id' => $workspaceId,
            'draft_id' => $draftId,
            'state' => DealState::Funded->value,
            'deadline_at' => $deadline->toIso8601String(),
            'deadline_kind' => 'dispatch',
            'windows_hours' => $windows === null ? null : json_encode($windows->toArray(), JSON_THROW_ON_ERROR),
            'version' => 0,
            'created_at' => $now->toIso8601String(),
            'updated_at' => $now->toIso8601String(),
        ]);

        return new self($id, $workspaceId, $draftId, DealState::Funded, 0, 'dispatch', $deadline, $windows);
    }

    public static function find(int $workspaceId, int $id): ?self
    {
        $row = DB::table('escrow_deals')->where('id', $id)->where('workspace_id', $workspaceId)->first();

        return $row === null ? null : self::fromRow($row);
    }

    public static function findByDraft(int $workspaceId, int $draftId): ?self
    {
        $row = DB::table('escrow_deals')->where('draft_id', $draftId)->where('workspace_id', $workspaceId)->first();

        return $row === null ? null : self::fromRow($row);
    }

    private static function fromRow(object $row): self
    {
        return new self(
            (int) $row->id,
            (int) $row->workspace_id,
            (int) $row->draft_id,
            DealState::from($row->state),
            (int) $row->version,
            $row->deadline_kind,
            $row->deadline_at === null ? null : CarbonImmutable::parse($row->deadline_at),
            DealWindows::forDeal($row),
        );
    }
}

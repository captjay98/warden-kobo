<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Queries;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Queries\LedgerVerifier;

/** The workspace ledger tape, filterable: deal ref, account kind, direction, operation, date range. Read-only; one workspace. */
final class LedgerTape
{
    public const PAGE = 200;
    public const EXPORT_CAP = 10000;

    public const KINDS = ['processor_clearing', 'party', 'hold', 'platform_fee'];

    /**
     * @param  array{deal?: ?string, kind?: ?string, direction?: ?string, operation?: ?string, from?: ?string, to?: ?string}  $f
     * @return list<array{at: string, posting: int, operation: string, account: string, direction: string, amount_minor: int, amount: string}>
     */
    public static function rows(int $workspaceId, array $f, int $limit = self::PAGE): array
    {
        return self::query($workspaceId, $f)->orderBy('e.id', 'desc')->limit($limit)
            ->get(['e.created_at', 'e.posting_id', 'p.operation', 'a.kind', 'a.ref', 'e.direction', 'e.amount_minor'])
            ->map(fn (object $r): array => [
                'at' => (string) $r->created_at, 'posting' => (int) $r->posting_id, 'operation' => (string) $r->operation,
                'account' => "{$r->kind}:{$r->ref}", 'direction' => (string) $r->direction,
                'amount_minor' => (int) $r->amount_minor, 'amount' => NairaFormatter::forConsole((int) $r->amount_minor),
            ])->values()->all();
    }

    /** Same rows, oldest first, for the CSV: naira text comes from the verifier's integer formatter. */
    public static function export(int $workspaceId, array $f): \Generator
    {
        $rows = self::query($workspaceId, $f)->orderBy('e.id')->limit(self::EXPORT_CAP)
            ->select(['e.created_at', 'e.posting_id', 'p.operation', 'a.kind', 'a.ref', 'e.direction', 'e.amount_minor'])->cursor();
        foreach ($rows as $r) {
            yield [(string) $r->created_at, (int) $r->posting_id, (string) $r->operation, "{$r->kind}:{$r->ref}", (string) $r->direction, (int) $r->amount_minor, LedgerVerifier::nairaText((int) $r->amount_minor)];
        }
    }

    private static function query(int $workspaceId, array $f): Builder
    {
        $q = DB::table('kobo_entries as e')->join('kobo_accounts as a', 'a.id', '=', 'e.account_id')->join('kobo_postings as p', 'p.id', '=', 'e.posting_id')
            ->where('e.workspace_id', $workspaceId);
        $deal = trim((string) ($f['deal'] ?? ''));
        if ($deal !== '') {
            $dealId = DB::table('escrow_deals as d')->join('warden_drafts as dr', 'dr.id', '=', 'd.draft_id')
                ->where('d.workspace_id', $workspaceId)->where('dr.ref', $deal)->value('d.id');
            $hold = $dealId === null ? null : DB::table('kobo_accounts')->where(['workspace_id' => $workspaceId, 'kind' => 'hold', 'ref' => "hold:{$dealId}"])->value('id');
            $postings = $hold === null ? [] : DB::table('kobo_entries')->where('account_id', $hold)->where('workspace_id', $workspaceId)->distinct()->pluck('posting_id')->all();
            $q->whereIn('e.posting_id', $postings);
        }
        $kind = (string) ($f['kind'] ?? '');
        if (in_array($kind, self::KINDS, true)) {
            $q->where('a.kind', $kind);
        }
        $direction = (string) ($f['direction'] ?? '');
        if (in_array($direction, ['debit', 'credit'], true)) {
            $q->where('e.direction', $direction);
        }
        $operation = trim((string) ($f['operation'] ?? ''));
        if ($operation !== '') {
            $q->where('p.operation', $operation);
        }
        if (($from = self::day($f['from'] ?? null)) !== null) {
            $q->where('e.created_at', '>=', $from->startOfDay()->toIso8601String());
        }
        if (($to = self::day($f['to'] ?? null)) !== null) {
            $q->where('e.created_at', '<', $to->addDay()->startOfDay()->toIso8601String());
        }

        return $q;
    }

    private static function day(mixed $value): ?CarbonImmutable
    {
        $value = is_string($value) ? trim($value) : '';
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }
        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $value, 'UTC') ?: null;
        } catch (\Throwable) {
            return null;
        }
    }
}

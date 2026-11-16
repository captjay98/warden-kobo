<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use WardenKobo\Queries\LedgerVerifier;

/**
 * What each outcome would mean for one viewer (design 19.7): sentences from PlainWords and structured amounts as naira text,
 * never a float and never kobo. Both apps' explain tools return exactly this.
 */
final class OutcomeExplainer
{
    public const OUTCOMES = ['release', 'reject_returned', 'not_returned'];

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, array{sentences: list<string>, amounts: list<array{role: string, amount_naira: string}>}>
     */
    public static function forPayload(array $payload, string $viewer, ?string $namespace = null): array
    {
        $out = [];
        foreach (self::OUTCOMES as $outcome) {
            $plan = PayoutPlanner::projectDraft($payload, $outcome);
            $amounts = [];
            foreach (PlainWords::legsFor($plan, $viewer) as $amount) {
                $amounts[] = ['role' => $viewer, 'amount_naira' => LedgerVerifier::nairaText($amount)];
            }
            $out[$outcome] = [
                'sentences' => array_map(fn (Sentence $s): string => $s->text, PlainWords::forOrNothing($plan, $viewer, $outcome, $namespace)),
                'amounts' => $amounts,
            ];
        }

        return $out;
    }

    /** @return array<string, array{sentences: list<string>, amounts: list<array{role: string, amount_naira: string}>}> */
    public static function forDraft(int $workspaceId, int $draftId, string $viewer, ?string $namespace = null): array
    {
        $row = DB::table('warden_drafts')->where('id', $draftId)->where('workspace_id', $workspaceId)->first()
            ?? throw new InvalidArgumentException('Not found.');

        return self::forPayload(json_decode((string) $row->payload, true, 512, JSON_THROW_ON_ERROR), $viewer, $namespace);
    }
}

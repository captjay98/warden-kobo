<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\Letting;
use App\Services\Disputes\DisputeEvidence;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use WardenKobo\Queries\DealEvents;

/**
 * The default, zero-cost dispute summarizer (MG-R9.3d, design §9): the last two steps of the letting's
 * own event log, in plain words, plus the closing line that the split is a person's decision. No model
 * call, no fault finding, no codes, no amounts that are not already stored.
 */
final class TimelineDisputeSummarizer implements DisputeSummarizerInterface
{
    /** Named when the deal's own log is too short to fill three bullets. */
    private const OPENING = 'The tenant and the landlord agreed the terms and MaiGida took the rent into escrow.';

    private const DECISION = 'How the money is shared is a person\'s decision: this timeline names no fault and decides nothing.';

    public function __construct(private readonly DisputeEvidence $evidence) {}

    public function summarize(Letting $letting): array
    {
        $count = count($this->evidence->for($letting));
        $arrival = DB::table('lettings')->where('id', $letting->id)->first(['arrival_media_kind', 'dispute_arrival_unconfirmed']);
        $timeline = [];
        foreach ($this->events($letting) as $row) {
            $line = $this->sentence($row['event'], $row['at'], $count, $arrival?->arrival_media_kind, (bool) ($arrival?->dispute_arrival_unconfirmed));
            if ($line !== null) {
                $timeline[] = $line;
            }
        }

        $bullets = array_merge(array_slice($timeline, -2), [self::DECISION]);
        if (count($bullets) < 3) {
            array_unshift($bullets, self::OPENING);
        }

        return array_values(array_slice($bullets, 0, 3));
    }

    /** @return list<array{at: string, event: string}> read through the package's read-only event history */
    private function events(Letting $letting): array
    {
        return DealEvents::forDeal((int) $letting->workspace_id, (int) $letting->deal_id);
    }

    /** One plain sentence per step; null for steps that are not part of the handover story. */
    private function sentence(string $event, string $at, int $evidenceCount, ?string $arrivalMedia = null, bool $unconfirmed = false): ?string
    {
        $when = CarbonImmutable::parse($at)->format('j M Y, H:i');

        return match ($event) {
            'dispatch' => "The landlord told MaiGida the flat was ready on {$when}.",
            'arrive' => "The keys were confirmed on site at the flat on {$when}, opening the 48-hour handover window.".($arrivalMedia === null ? '' : ' The person who confirmed the keys attached a '.($arrivalMedia === 'video' ? 'video' : 'photo').'.'),
            'dispute' => ($evidenceCount > 0
                ? "The tenant opened a dispute on {$when} and attached {$evidenceCount} item(s) of evidence."
                : "The tenant opened a dispute on {$when}.").($unconfirmed ? ' The tenant had not yet confirmed receiving the keys.' : ''),
            'release', 'reject_no_return' => "The handover ended on {$when} with the outcome the tenant's code chose.",
            'resolve' => "A person decided how to share the money on {$when}.",
            default => null,
        };
    }
}

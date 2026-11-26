<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\Letting;
use App\Services\Disputes\DisputeEvidence;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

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
        $timeline = [];
        foreach ($this->events($letting) as $row) {
            $line = $this->sentence((string) $row->event, (string) $row->created_at, $count);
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

    /** @return list<object> */
    private function events(Letting $letting): array
    {
        return DB::table('escrow_events')
            ->where('deal_id', $letting->deal_id)
            ->orderBy('id')
            ->get(['event', 'created_at'])
            ->all();
    }

    /** One plain sentence per step; null for steps that are not part of the handover story. */
    private function sentence(string $event, string $at, int $evidenceCount): ?string
    {
        $when = CarbonImmutable::parse($at)->format('j M Y, H:i');

        return match ($event) {
            'dispatch' => "The landlord told MaiGida the flat was ready on {$when}.",
            'arrive' => "The keys were confirmed on site at the flat on {$when}, opening the 48-hour handover window.",
            'dispute' => $evidenceCount > 0
                ? "The tenant opened a dispute on {$when} and attached {$evidenceCount} item(s) of evidence."
                : "The tenant opened a dispute on {$when}.",
            'release', 'reject_no_return' => "The handover ended on {$when} with the outcome the tenant's code chose.",
            'resolve' => "A person decided how to share the money on {$when}.",
            default => null,
        };
    }
}

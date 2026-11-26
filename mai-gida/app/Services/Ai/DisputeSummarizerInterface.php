<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\Letting;

/**
 * The Invisible-AI boundary for the dispute resolver (MG-R9.3d, design §9). A three-bullet,
 * plain-words timeline of what happened on the letting, for the human resolver on Screen 19.
 *
 * Neutral by construction: it names no fault and decides nothing. The resolver makes 100% of the
 * allocation decision (MG-R7.4), and nothing here can move money (MG-R9.1).
 */
interface DisputeSummarizerInterface
{
    /**
     * @return list<string> exactly three neutral bullets
     */
    public function summarize(Letting $letting): array;
}

<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\Letting;

/**
 * The Invisible-AI boundary for the deed review (MG-R9.3c, design §9). Three plain-language highlights
 * of the terms a tenant is about to sign, with an English / Hausa / Pidgin display toggle.
 *
 * It is optional and invisible: it never computes an amount, never enforces a cap and never touches
 * money, parties or approval (MG-R9.1) — it only reads stored terms and words them. The default driver
 * is a deterministic template, so sandbox and CI need no model.
 */
interface DeedExplainerInterface
{
    /**
     * @param  string  $locale  `en` | `ha` | `pcm` (any other locale falls back to English)
     * @return list<string> exactly three highlights, in Naira, never in kobo
     */
    public function highlights(Letting $letting, string $locale = 'en'): array;
}

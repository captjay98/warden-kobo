<?php

declare(strict_types=1);

namespace WardenKobo\Queries;

use WardenKobo\Escrow\OutcomeExplainer;

/** Read-only door to OutcomeExplainer for tools, which may not reach the Escrow namespace themselves. */
final class DealOutcomes
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, array{sentences: list<string>, amounts: list<array{role: string, amount_naira: string}>}>
     */
    public static function forPayload(array $payload, string $viewer, ?string $namespace = null): array
    {
        return OutcomeExplainer::forPayload($payload, $viewer, $namespace);
    }
}

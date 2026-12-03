<?php

declare(strict_types=1);

namespace WardenKobo\Ops;

use Closure;

/**
 * How an app presents itself in the ops panel: its label, its words for a deal, its role labels and, optionally, links
 * into its own screens. A value object: the panel never reads an app's code, only what the app hands it here.
 */
final readonly class OpsProfile
{
    /**
     * @param  array<string, string>  $partyLabels  neutral role => the app's label
     * @param  (Closure(string): ?string)|null  $resolveUrl  deal ref => the app's own resolve page
     * @param  (Closure(int): ?string)|null  $proofUrl  proof id => a signed link to the proof
     */
    public function __construct(
        public string $appLabel = 'Operations',
        public string $entityLabel = 'Deal',
        public string $entityPlural = 'Deals',
        public array $partyLabels = [],
        public string $accent = 'brand',
        public ?Closure $resolveUrl = null,
        public ?Closure $proofUrl = null,
        public ?string $homeUrl = null,
    ) {
    }

    public function roleLabel(string $role): string
    {
        return $this->partyLabels[$role] ?? ucfirst($role);
    }

    public function resolveLink(string $ref): ?string
    {
        return $this->resolveUrl === null ? null : ($this->resolveUrl)($ref);
    }

    public function proofLink(int $proofId): ?string
    {
        return $this->proofUrl === null ? null : ($this->proofUrl)($proofId);
    }
}

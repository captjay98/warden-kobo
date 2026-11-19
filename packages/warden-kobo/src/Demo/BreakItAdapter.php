<?php

declare(strict_types=1);

namespace WardenKobo\Demo;

use WardenKobo\Warden\Draft;

/**
 * What Break It needs from an app (design 9): a fresh funded deal of the app's own kind, and a way to replace the payee's
 * stored payout account directly, the way a mistake or an attacker would. The package knows no app words.
 */
interface BreakItAdapter
{
    /** @return array{draft: Draft, deal: int} a new approved deal in `funded`, in the current workspace */
    public function fundedDemoDeal(): array;

    /** Replace the payee's payout account with another one by a direct database write. */
    public function swapPayeeAccount(Draft $draft): void;

    /** Where the app's existing flow for a brand-new draft lives (HEIST-R3.8): the only way to change a price after approval. */
    public function newDraftUrl(): string;

    /** @return array{field: string, label: string} the payload field a thief raises at the door, and its plain name */
    public function feeLine(): array;

    /** The approver's name in the app's own words, lower case, from its config/roles.php. */
    public function approverLabel(): string;

    /** One plain sentence saying what the vault holds, in the app's own words (for the app's own labels, such as a catalog name). */
    public function vaultLine(): string;
}

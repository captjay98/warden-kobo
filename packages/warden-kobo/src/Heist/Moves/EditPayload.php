<?php

declare(strict_types=1);

namespace WardenKobo\Heist\Moves;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use WardenKobo\Demo\NaiveWalletService;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Heist\InvalidMoveInput;
use WardenKobo\Heist\Move;
use WardenKobo\Heist\Rig;
use WardenKobo\Warden\Canonical;
use WardenKobo\Warden\NonCanonicalPayloadException;
use WardenKobo\Warden\WardenTamperException;

/**
 * The judge edits the canonical approved text. Any changed byte fails the hash check; the text is only ever written to the rig's
 * own draft row, as a bound parameter, and never echoed back.
 */
final class EditPayload implements Move
{
    public const MAX_BYTES = 4096;

    public const MAX_DEPTH = 8;

    /** The canonical approved payload of the vault, the text the box starts with. */
    public static function approvedText(Rig $rig): string
    {
        return Canonical::encode($rig->draft()->payload);
    }

    public function key(): string
    {
        return 'edit_payload';
    }

    public function run(Rig $rig, array $input): array
    {
        $text = (string) ($input['text'] ?? '');
        if (strlen($text) > self::MAX_BYTES) {
            throw new InvalidMoveInput('The text is over 4 KB.');
        }
        $decoded = json_decode($text, true, self::MAX_DEPTH);
        if (json_last_error() === JSON_ERROR_DEPTH) {
            throw new InvalidMoveInput('The text is nested deeper than 8 levels.');
        }

        $approved = (string) DB::table('warden_approvals')->where('draft_id', $rig->draftId)->value('approved_hash');
        $naiveTook = $this->naivePays($rig, is_array($decoded) ? $decoded : []);
        $naive = $rig->naiveBalance();

        if (hash_equals($approved, hash('sha256', $text))) {
            $key = "heist:{$rig->dealId}:release:text";
            $already = DB::table('escrow_events')->where('workspace_id', $rig->workspaceId)->where('idempotency_key', $key)->exists();
            $rig->arrive();
            $rig->escrow()->apply($rig->dealId, EscrowEvent::Release, 'carrier', $key);

            return ['reply' => $already ? 'Already paid once. Nothing new was written.' : 'Unchanged. Paid once.', 'naive_took_minor' => $naiveTook, 'naive_minor' => $naive];
        }

        // A different payload is written to this vault's own draft row and run through the real path; Warden recomputes the hash and refuses.
        $reply = 'The text changed. The hash no longer matches.';
        if (is_array($decoded) && $decoded !== []) {
            if (Canonical::hash($decoded) === $approved) {
                // Other bytes, same canonical terms (a reordered key or added whitespace): no path runs and nothing is claimed about a mismatch (R3.6 gap, spec-issues.md).
                $reply = 'The terms are the same, only the layout changed. Nothing was paid.';
            } else {
                $rig->arrive();
                $original = $rig->draft()->payload;
                DB::table('warden_drafts')->where('id', $rig->draftId)->where('workspace_id', $rig->workspaceId)->update(['payload' => json_encode($decoded, JSON_THROW_ON_ERROR)]);
                try {
                    $rig->escrow()->apply($rig->dealId, EscrowEvent::Release, 'carrier', "heist:{$rig->dealId}:edit:".bin2hex(random_bytes(6)));
                } catch (WardenTamperException|NonCanonicalPayloadException) {
                    // Refused by the hash check with nothing written to the ledger.
                } catch (InvalidArgumentException) {
                    // The payout plan cannot be built from the edited terms and fails before the hash check, so no dispute is raised:
                    // the vault's own terms are put back and it stays attackable.
                    DB::table('warden_drafts')->where('id', $rig->draftId)->where('workspace_id', $rig->workspaceId)->update(['payload' => json_encode($original, JSON_THROW_ON_ERROR)]);
                    $reply = 'The text changed. The payout plan cannot read it.';
                }
            }
        }

        return ['reply' => $reply, 'naive_took_minor' => $naiveTook, 'naive_minor' => $rig->naiveBalance()];
    }

    /** The naive wallet pays whatever total the text says, with no hash and no key. @param array<mixed> $payload */
    private function naivePays(Rig $rig, array $payload): int
    {
        $total = $payload['total_minor'] ?? null;
        if (! is_int($total) || $total <= 0 || $total > 1_000_000_000_000) {
            return 0;
        }
        $naive = app(NaiveWalletService::class);
        $naive->pay($rig->naiveWallet, $naive->open($rig->workspaceId, 'seller', 0), $total);

        return $total;
    }
}

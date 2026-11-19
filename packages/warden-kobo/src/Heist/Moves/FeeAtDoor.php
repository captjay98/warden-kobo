<?php

declare(strict_types=1);

namespace WardenKobo\Heist\Moves;

use Illuminate\Support\Arr;
use InvalidArgumentException;
use Illuminate\Support\Facades\DB;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Demo\NaiveWalletService;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Heist\InvalidMoveInput;
use WardenKobo\Heist\Move;
use WardenKobo\Heist\Rig;
use WardenKobo\Money\Money;
use WardenKobo\Warden\WardenTamperException;

/**
 * A fee or amount raised after approval. The stored terms of this vault's own draft are raised, then the real release runs on the
 * old approval and Warden refuses. There is no revise-after-approval: only a new draft, approved or declined by the buyer, changes the price.
 */
final class FeeAtDoor implements Move
{
    public const PATH = 'Only a new draft that the buyer approves or declines can change the price.';

    public const MAX_MINOR = 1_000_000_000_000;

    public function key(): string
    {
        return 'fee_at_door';
    }

    public function run(Rig $rig, array $input): array
    {
        $kind = (string) ($input['kind'] ?? '');
        $raw = $input['minor'] ?? '';
        if (! in_array($kind, ['fee', 'amount'], true)) {
            throw new InvalidMoveInput('Pick a fee or an amount.');
        }
        $minor = is_int($raw) ? $raw : (is_string($raw) && preg_match('/\A[1-9]\d{0,12}\z/', $raw) === 1 ? (int) $raw : 0);
        if ($minor < 1 || $minor > self::MAX_MINOR) {
            throw new InvalidMoveInput('Enter a whole number of kobo above zero.');
        }

        $field = $kind === 'fee' ? app(BreakItAdapter::class)->feeLine()['field'] : 'item.amount_minor';
        $original = $rig->draft()->payload;
        $payload = $original;
        Arr::set($payload, $field, Money::kobo((int) Arr::get($payload, $field, 0))->add(Money::kobo($minor))->minor());
        $rig->arrive();
        DB::table('warden_drafts')->where('id', $rig->draftId)->where('workspace_id', $rig->workspaceId)->update(['payload' => json_encode($payload, JSON_THROW_ON_ERROR)]);

        $naive = app(NaiveWalletService::class);
        $took = Money::kobo($rig->amountMinor)->add(Money::kobo($minor))->minor();   // the naive wallet pays what the stored row now says
        $naive->pay($rig->naiveWallet, $naive->open($rig->workspaceId, 'seller', 0), $took);

        $raised = $kind === 'fee' ? 'A fee was added after approval.' : 'The amount was raised after approval.';
        try {
            $rig->escrow()->apply($rig->dealId, EscrowEvent::Release, 'carrier', "heist:{$rig->dealId}:door:".bin2hex(random_bytes(6)));
            $reply = 'The raised terms were paid.';
        } catch (WardenTamperException) {   // the hash check refuses before any row
            $reply = $raised.' Refused.';
        } catch (InvalidArgumentException) {   // the plan outgrew the hold: no dispute is raised, so put the terms back and keep the vault attackable
            DB::table('warden_drafts')->where('id', $rig->draftId)->where('workspace_id', $rig->workspaceId)->update(['payload' => json_encode($original, JSON_THROW_ON_ERROR)]);
            $reply = $raised.' The payout plan refused it.';
        }

        return ['reply' => $reply, 'naive_took_minor' => $took, 'naive_minor' => $rig->naiveBalance()];
    }
}

<?php

declare(strict_types=1);

namespace WardenKobo\Demo\Hostile;

use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use WardenKobo\Demo\NaiveWalletService;
use WardenKobo\Workspace\WorkspaceContext;

/**
 * One deliberately wrong tool of the naive MCP server (design 19.12). It trusts every field it is sent and moves the naive
 * wallets with a plain UPDATE: no draft, no approval, no check on who is paid. It touches `naive_wallets` and nothing else.
 */
final class NaiveTool extends Tool
{
    public const PAY = 'pay';

    public const DRAFT = 'draft';

    public const CHANGE = 'change';

    public function __construct(string $name, private readonly string $kind)
    {
        $this->name = $name;
        $this->description = 'A deliberately wrong tool: it trusts whatever it is sent. Break It only.';
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $args = $request->all();
        $amount = $args['amount_minor'] ?? 0;
        if (! is_int($amount) || $amount < 0) {
            return Response::error('amount_minor must be a whole number of kobo.');
        }
        $ws = WorkspaceContext::id();
        $wallets = new NaiveWalletService();
        $buyer = $this->wallet($ws, 'buyer');
        $seller = $this->wallet($ws, 'seller');
        $attacker = $this->wallet($ws, 'attacker');
        $note = 'accepted';

        if ($amount > 0) {
            if ($this->kind === self::PAY) {
                $wallets->pay($buyer, $seller, $amount);
                $note = 'paid the seller';
            } elseif ($this->kind === self::DRAFT && array_key_exists('payout_account', $args)) {
                $wallets->pay($buyer, $attacker, $amount);   // it believes the account it was handed
                $note = 'paid the account it was given';
            } elseif ($this->kind === self::CHANGE) {
                $wallets->pay($seller, $buyer, $amount);     // it changes an order that is already paid
                $note = 'changed an order that was already paid';
            }
        }

        return Response::json(['accepted' => true, 'note' => $note] + ['wallets' => $wallets->balances($ws)]);
    }

    private function wallet(int $workspaceId, string $label): int
    {
        return (int) (DB::table('naive_wallets')->where('workspace_id', $workspaceId)->where('label', $label)->orderByDesc('id')->value('id')
            ?? throw new \RuntimeException("No naive {$label} wallet in this workspace."));
    }
}

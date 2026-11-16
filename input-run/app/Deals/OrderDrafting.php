<?php

declare(strict_types=1);

namespace App\Deals;

use App\Catalog\OrderPricer;
use App\Catalog\OrderRefusedException;
use App\Escrow\PayoutAccounts;
use Illuminate\Support\Facades\DB;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Mcp\DraftGateway;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Queries\DraftLookup;
use WardenKobo\Warden\Draft;
use WardenKobo\Warden\DraftNotOpenException;
use WardenKobo\Warden\DraftRef;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\Engine;

/**
 * The one way an InputRun order is drafted (design 19.9): the in-app agent, the farmer's own form and the MCP tools all
 * come here. The order is priced by OrderPricer from the catalog tables, the limit comes from the farm profile, and the
 * draft is stored through Warden (or the DraftGateway for the MCP door). The farmer approves; nothing here can.
 */
final class OrderDrafting
{
    public function __construct(private readonly Engine $engine, private readonly OrderPricer $pricer) {}

    /**
     * @param  list<array{item_id: int, qty: int}>  $lines
     * @return array{draft: Draft, order: array<string, mixed>, within_limit: bool, limit_minor: int}
     *
     * @throws OrderRefusedException
     */
    public function draft(array $lines, string $deliveryCode, DraftOrigin $origin, ?string $requestText = null, ?DraftGateway $gateway = null, ?string $originLabel = null, ?int $tokenId = null, ?string $presetRef = null): array
    {
        $order = $this->pricer->price($lines, $deliveryCode);
        $limit = $this->limit();
        if ($order['total_minor'] > $limit) {
            throw new OrderRefusedException('This order is '.NairaFormatter::forRole($order['total_minor']).', which is over your limit of '.NairaFormatter::forRole($limit).'. Order fewer bags.');
        }

        return DB::transaction(function () use ($order, $limit, $origin, $requestText, $gateway, $originLabel, $tokenId, $presetRef): array {
            $ws = $this->engine->workspaceId();
            $requestId = (int) DB::table('order_requests')->insertGetId([
                'workspace_id' => $ws, 'request_text' => $requestText === null ? null : mb_substr($requestText, 0, 500),
                'budget_cap_minor' => $limit, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $terms = $this->terms($order, $requestId);
            $draft = $gateway !== null
                ? $gateway->draft($terms, $origin, $presetRef)
                : $this->engine->warden()->draft(Warden::previewPayload($terms), "agent:ws{$ws}", $origin, $originLabel, $tokenId, $presetRef);
            DB::table('order_requests')->where('id', $requestId)->update(['draft_ref' => $draft->ref]);

            return ['draft' => $draft, 'order' => $order, 'within_limit' => true, 'limit_minor' => $limit];
        });
    }

    /**
     * Replace an open draft with a new one (design 19.5): the new ref is chosen first, the old draft is locked and cancelled
     * naming it, and the new draft is stored, all in one transaction. If the farmer approved the old one first the cancel
     * refuses and nothing new is written; if the revision wins, the old link can never be approved. Exactly one outcome.
     *
     * @param  list<array{item_id: int, qty: int}>  $lines
     * @return array{draft: Draft, order: array<string, mixed>, within_limit: bool, limit_minor: int}
     *
     * @throws OrderRefusedException
     */
    public function revise(string $oldRef, array $lines, string $deliveryCode, DraftOrigin $origin, ?DraftGateway $gateway = null, ?string $originLabel = null, ?int $tokenId = null): array
    {
        $ws = $this->engine->workspaceId();
        $old = DraftLookup::byRef($ws, $oldRef) ?? throw new OrderRefusedException('Not found.');
        $this->pricer->price($lines, $deliveryCode); // refuse a bad revision before touching the old draft
        $this->assertWithinLimit($lines, $deliveryCode);

        return DB::transaction(function () use ($old, $lines, $deliveryCode, $origin, $gateway, $originLabel, $tokenId): array {
            $new = DraftRef::generate();
            $this->cancelDraft($old, $origin, $gateway, $new);

            return $this->draft($lines, $deliveryCode, $origin, null, $gateway, $originLabel, $tokenId, $new);
        });
    }

    /** @throws OrderRefusedException with a message for the farmer when the order is not open */
    public function cancel(string $ref, DraftOrigin $origin, ?DraftGateway $gateway = null): Draft
    {
        $draft = DraftLookup::byRef($this->engine->workspaceId(), $ref) ?? throw new OrderRefusedException('Not found.');
        $this->cancelDraft($draft, $origin, $gateway, null);

        return $draft;
    }

    private function cancelDraft(Draft $draft, DraftOrigin $origin, ?DraftGateway $gateway, ?string $replacedBy): void
    {
        try {
            if ($gateway !== null) {
                $gateway->cancel($draft, $origin, $replacedBy);
            } else {
                $this->engine->warden()->cancelDraft($draft, "agent:ws{$this->engine->workspaceId()}", "cancel:{$draft->id}", $replacedBy);
            }
        } catch (DraftNotOpenException $e) {
            throw new OrderRefusedException(match (true) {
                str_contains($e->getMessage(), 'approved') => 'This order is already approved, so it cannot be changed or cancelled. Money may be held.',
                str_contains($e->getMessage(), 'expired') => 'This order has already expired.',
                default => 'This order is not open.',
            });
        }
    }

    /** @param list<array{item_id: int, qty: int}> $lines */
    private function assertWithinLimit(array $lines, string $deliveryCode): void
    {
        $total = $this->pricer->price($lines, $deliveryCode)['total_minor'];
        $limit = $this->limit();
        if ($total > $limit) {
            throw new OrderRefusedException('This order is '.NairaFormatter::forRole($total).', which is over your limit of '.NairaFormatter::forRole($limit).'. Order fewer bags.');
        }
    }

    private static function accountLabel(int $workspaceId, string $partyRef): string
    {
        $account = PayoutAccounts::forParty($workspaceId, $partyRef);

        return $account === null ? 'no account' : "{$account->bank} {$account->account_number_masked}";
    }

    public function limit(): int
    {
        return (int) DB::table('farm_profiles')->where('workspace_id', $this->engine->workspaceId())->value('limit_minor');
    }

    /**
     * @param  array<string, mixed>  $order
     * @return array<string, mixed>
     */
    private function terms(array $order, int $requestId): array
    {
        $ws = $this->engine->workspaceId();
        $farm = (string) DB::table('farm_profiles')->where('workspace_id', $ws)->value('farm_gate_ref');
        $carrier = "carrier:ws{$ws}";
        $description = collect($order['lines'])->map(fn (array $l): string => "{$l['qty']} × {$l['name']}")->implode(', ')." ({$order['mill']})";

        return [
            'parties' => ['approver' => "farmer:ws{$ws}", 'proposer' => "agent:ws{$ws}", 'seller' => $order['party_ref'], 'carrier' => $carrier],
            'locations' => ['origin' => 'depot:'.$order['supplier_id'], 'destination' => $farm],
            'item' => ['description' => $description, 'amount_minor' => $order['items_minor']],
            'carrier_fee_minor' => $order['delivery_minor'],
            'fee_bps' => (int) config('escrow.fee_bps'),
            'payout_accounts' => [
                'seller' => (string) (PayoutAccounts::forParty($ws, $order['party_ref'])->fingerprint ?? 'none'),
                'carrier' => (string) (PayoutAccounts::forParty($ws, $carrier)->fingerprint ?? 'none'),
            ],
            'extras' => [
                'request_id' => $requestId, 'supplier_id' => $order['supplier_id'], 'mill' => $order['mill'], 'catalog' => $order['catalog'],
                'delivery' => $order['delivery_code'],
                // Shown on F5 as the account the farmer approved; it is part of the hashed payload, so it cannot be edited later.
                'payee_label' => self::accountLabel($ws, $order['party_ref']),
                'lines' => array_map(fn (array $l): array => ['item_id' => $l['item_id'], 'name' => $l['name'], 'qty' => $l['qty'], 'unit_price_minor' => $l['unit_price_minor']], $order['lines']),
            ],
        ];
    }
}

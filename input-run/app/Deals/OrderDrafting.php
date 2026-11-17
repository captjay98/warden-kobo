<?php

declare(strict_types=1);

namespace App\Deals;

use App\Catalog\OrderPricer;
use App\Catalog\OrderRefusedException;
use App\Escrow\PayoutAccounts;
use Illuminate\Support\Facades\DB;
use App\Catalog\FarmProfiles;
use App\Catalog\LiveOffers;
use WardenKobo\Accounts\PayoutAccountStore;
use WardenKobo\Auth\WkUser;
use WardenKobo\Members\MemberLimitException;
use WardenKobo\Members\MemberLimits;
use WardenKobo\Parties\Parties;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Parties\PartyRefusedException;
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
    public function draft(array $lines, string $deliveryCode, DraftOrigin $origin, ?string $requestText = null, ?DraftGateway $gateway = null, ?string $originLabel = null, ?int $tokenId = null, ?string $presetRef = null, ?WkUser $farmer = null): array
    {
        $farmer = self::member($farmer);
        $order = $this->pricer->price($lines, $deliveryCode);
        $limit = $this->limit($farmer);
        if ($order['total_minor'] > $limit) {
            throw new OrderRefusedException('This order is '.NairaFormatter::forRole($order['total_minor']).', which is over your limit of '.NairaFormatter::forRole($limit).'. Order fewer bags.');
        }

        if ($farmer !== null) {
            $this->assertMemberMayDraft($farmer);
        }

        return DB::transaction(function () use ($order, $limit, $origin, $requestText, $gateway, $originLabel, $tokenId, $presetRef, $farmer): array {
            $ws = $this->engine->workspaceId();
            $requestId = (int) DB::table('order_requests')->insertGetId([
                'workspace_id' => $ws, 'request_text' => $requestText === null ? null : mb_substr($requestText, 0, 500),
                'budget_cap_minor' => $limit, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $terms = $this->terms($order, $requestId, $farmer);
            $draft = $gateway !== null
                ? $gateway->draft($terms, $origin, $presetRef)
                : $this->engine->warden()->draft(Warden::previewPayload($terms), "agent:ws{$ws}", $origin, $originLabel, $tokenId, $presetRef);
            DB::table('order_requests')->where('id', $requestId)->update(['draft_ref' => $draft->ref]);
            if ($farmer !== null) {
                $this->recordParties($draft, $terms, $farmer);
            }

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
    public function revise(string $oldRef, array $lines, string $deliveryCode, DraftOrigin $origin, ?DraftGateway $gateway = null, ?string $originLabel = null, ?int $tokenId = null, ?WkUser $farmer = null): array
    {
        $farmer = self::member($farmer);
        $ws = $this->engine->workspaceId();
        $old = DraftLookup::byRef($ws, $oldRef) ?? throw new OrderRefusedException('Not found.');
        $this->assertOwnOrder($old, $farmer);
        $this->pricer->price($lines, $deliveryCode); // refuse a bad revision before touching the old draft
        $this->assertWithinLimit($lines, $deliveryCode, $farmer);

        return DB::transaction(function () use ($old, $lines, $deliveryCode, $origin, $gateway, $originLabel, $tokenId, $farmer): array {
            $new = DraftRef::generate();
            $this->cancelDraft($old, $origin, $gateway, $new, $farmer);

            return $this->draft($lines, $deliveryCode, $origin, null, $gateway, $originLabel, $tokenId, $new, $farmer);
        });
    }

    /** @throws OrderRefusedException with a message for the farmer when the order is not open */
    public function cancel(string $ref, DraftOrigin $origin, ?DraftGateway $gateway = null, ?WkUser $farmer = null): Draft
    {
        $farmer = self::member($farmer);
        $draft = DraftLookup::byRef($this->engine->workspaceId(), $ref) ?? throw new OrderRefusedException('Not found.');
        $this->assertOwnOrder($draft, $farmer);
        $this->cancelDraft($draft, $origin, $gateway, null, $farmer);

        return $draft;
    }

    private function cancelDraft(Draft $draft, DraftOrigin $origin, ?DraftGateway $gateway, ?string $replacedBy, ?WkUser $farmer = null): void
    {
        try {
            if ($gateway !== null) {
                $gateway->cancel($draft, $origin, $replacedBy);
            } else {
                // The person's own cancel goes through the gate, so the proposer or approver role is checked (R22.2).
                $actor = $farmer ?? auth()->user();
                abort_unless($actor instanceof WkUser, 404);
                app(PartyGate::class)->cancelDraft($actor, $draft, "cancel:{$draft->id}", $replacedBy);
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
    private function assertWithinLimit(array $lines, string $deliveryCode, ?WkUser $farmer = null): void
    {
        $total = $this->pricer->price($lines, $deliveryCode)['total_minor'];
        $limit = $this->limit($farmer);
        if ($total > $limit) {
            throw new OrderRefusedException('This order is '.NairaFormatter::forRole($total).', which is over your limit of '.NairaFormatter::forRole($limit).'. Order fewer bags.');
        }
    }

    private static function accountLabel(int $workspaceId, string $partyRef): string
    {
        $account = PayoutAccounts::forParty($workspaceId, $partyRef);

        return $account === null ? 'no account' : "{$account->bank} {$account->account_number_masked}";
    }

    public function limit(?WkUser $farmer = null): int
    {
        return (int) (FarmProfiles::current($this->engine->workspaceId(), self::member($farmer))->limit_minor ?? 0);
    }

    /** Only a signed-in member of the live workspace drafts as themselves; a judge (or nobody) drafts the sandbox's order. */
    public static function member(?WkUser $user): ?WkUser
    {
        return $user !== null && $user->kind === 'member' ? $user : null;
    }

    /** A member may revise or cancel only an order they proposed (the draft's party rows, R22, R29.2). */
    private function assertOwnOrder(Draft $draft, ?WkUser $farmer): void
    {
        if ($farmer !== null && ! in_array('proposer', app(PartyGate::class)->roles($farmer, $draft), true)) {
            throw new OrderRefusedException('Not found.');
        }
    }

    private function assertMemberMayDraft(WkUser $farmer): void
    {
        try {
            app(MemberLimits::class)->assertCanDraft($farmer);
            app(MemberLimits::class)->assertCanCreateDeal($farmer);
        } catch (MemberLimitException) {
            throw new OrderRefusedException('You have reached the limit of open orders. Finish or cancel one first.');
        }
    }

    /**
     * The farmer is proposer, approver and buyer; the mill's member is the seller and its default accepted driver the carrier
     * (design 20.1). Parties refuses a driver who has not accepted the mill's invite (R23.9).
     *
     * @param  array<string, mixed>  $terms
     */
    private function recordParties(Draft $draft, array $terms, WkUser $farmer): void
    {
        $parties = app(Parties::class);
        try {
            foreach (['proposer', 'approver', 'buyer'] as $role) {
                $parties->add($draft, $role, $farmer, $farmer);
            }
            foreach (['seller' => 'seller', 'carrier' => 'carrier'] as $role => $key) {
                $parties->add($draft, $role, WkUser::query()->findOrFail((int) substr((string) $terms['parties'][$key], 5)), $farmer);
            }
        } catch (PartyRefusedException $e) {
            throw new OrderRefusedException(match ($e->reason) {
                'not_a_linked_carrier' => 'That mill\'s driver has not accepted the mill\'s invite yet, so the order cannot name them.',
                'unverified' => 'Verify your phone number before you order.',
                'no_payout_account' => 'The mill or its driver has no payout account yet, so this order cannot be made.',
                default => 'This order could not be made. Try again.',
            });
        }
    }

    /**
     * @param  array<string, mixed>  $order
     * @return array<string, mixed>
     */
    private function terms(array $order, int $requestId, ?WkUser $farmer = null): array
    {
        $ws = $this->engine->workspaceId();
        if ($farmer !== null) {
            return $this->memberTerms($order, $requestId, $farmer);
        }
        $farm = (string) FarmProfiles::current($ws, null)->farm_gate_ref;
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

    /**
     * A member's order (design 20.1): the parties are members, their payout fingerprints are read from the saved accounts.
     *
     * @param  array<string, mixed>  $order
     * @return array<string, mixed>
     */
    private function memberTerms(array $order, int $requestId, WkUser $farmer): array
    {
        $ws = $this->engine->workspaceId();
        $team = LiveOffers::team((int) $order['supplier_id'], $ws) ?? throw new OrderRefusedException('That mill cannot take orders yet.');
        $farm = FarmProfiles::current($ws, $farmer) ?? throw new OrderRefusedException('Your farm profile is missing. Sign out and in again.');
        if (! \Illuminate\Support\Facades\Gate::forUser($farmer)->allows('verified-member')) {
            throw new OrderRefusedException('Verify your phone number before you order.');
        }
        $accounts = app(PayoutAccountStore::class);
        $description = collect($order['lines'])->map(fn (array $l): string => "{$l['qty']} × {$l['name']}")->implode(', ')." ({$order['mill']})";

        return [
            'parties' => ['approver' => "user:{$farmer->id}", 'proposer' => "user:{$farmer->id}", 'seller' => "user:{$team['mill']}", 'carrier' => "user:{$team['driver']}"],
            'locations' => ['origin' => 'depot:'.$order['supplier_id'], 'destination' => (string) $farm->farm_gate_ref],
            'item' => ['description' => $description, 'amount_minor' => $order['items_minor']],
            'carrier_fee_minor' => $order['delivery_minor'],
            'fee_bps' => (int) config('escrow.fee_bps'),
            'payout_accounts' => ['seller' => $accounts->fingerprintFor($team['mill']), 'carrier' => $accounts->fingerprintFor($team['driver'])],
            'extras' => [
                'request_id' => $requestId, 'supplier_id' => $order['supplier_id'], 'mill' => $order['mill'], 'catalog' => $order['catalog'],
                'delivery' => $order['delivery_code'], 'payee_label' => $accounts->maskedLabel($team['mill']) ?? 'no account',
                'lines' => array_map(fn (array $l): array => ['item_id' => $l['item_id'], 'name' => $l['name'], 'qty' => $l['qty'], 'unit_price_minor' => $l['unit_price_minor']], $order['lines']),
            ],
        ];
    }
}

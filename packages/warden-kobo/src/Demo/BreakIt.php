<?php

declare(strict_types=1);

namespace WardenKobo\Demo;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Heist\Rig;
use WardenKobo\Processor\SandboxWebhookController;
use WardenKobo\Processor\WebhookReconciler;
use WardenKobo\Warden\WardenTamperException;
use WardenKobo\Workspace\Engine;

/**
 * The Break It scenarios (design 9, R16.6). Each runs the same event against a deliberately wrong wallet and against
 * Warden + Kobo, and returns values read back from the database rows afterwards, never from memory.
 */
final class BreakIt
{
    public function __construct(private readonly Engine $engine, private readonly BreakItAdapter $adapter, private readonly NaiveWalletService $naive) {}

    /**
     * Scenario 1: the same signed `charge.success` delivered twice.
     *
     * @return array<string, mixed>
     */
    public function duplicateWebhook(?Rig $rig = null): array
    {
        $ws = $this->engine->workspaceId();
        ['draft' => $draft, 'deal' => $deal] = $this->demo($rig);
        $total = (int) $draft->payload['total_minor'];
        $buyer = $this->naive->open($ws, 'buyer', 0);
        $chargeId = ($rig?->chargeId ?? '') !== '' ? $rig->chargeId : substr((string) DB::table('kobo_postings')->where('workspace_id', $ws)->where('idempotency_key', 'like', 'fund:%')->orderByDesc('id')->value('idempotency_key'), 5);
        $event = ['id' => 'evt_'.$chargeId.'_'.bin2hex(random_bytes(3)), 'type' => 'charge.success', 'data' => ['charge_id' => $chargeId, 'reference' => "ws{$ws}:draft{$draft->id}", 'amount_minor' => $total]];
        $entriesBefore = $this->entries($ws);

        $statuses = [];
        for ($i = 0; $i < 2; $i++) {
            $statuses[] = $this->deliver($event);
            $this->naive->credit($buyer, $total);   // the naive handler credits on every delivery it sees
        }

        return [
            'scenario' => 'duplicate_webhook',
            'naive' => ['buyer_wallet_minor' => $this->naive->balance($buyer), 'credited_times' => 2, 'expected_minor' => $total],
            'warden' => [
                'deliveries' => $statuses, 'webhook_rows' => (int) DB::table('webhook_events')->where('workspace_id', $ws)->where('event_id', $event['id'])->count(),
                'ledger_entries_before' => $entriesBefore, 'ledger_entries_after' => $this->entries($ws), 'hold_minor' => (int) DB::table('kobo_holds')->where('deal_id', $deal)->value('remaining_minor'),
            ],
        ];
    }

    /**
     * Scenario 2, step one: a deal waiting for its release, and a wallet pair for the naive side.
     *
     * @return array{deal: int, naive_buyer: int, naive_seller: int, total_minor: int}
     */
    public function prepareRace(?Rig $rig = null): array
    {
        $ws = $this->engine->workspaceId();
        ['draft' => $draft, 'deal' => $deal] = $this->demo($rig);
        $this->arrive($deal, 'race');
        $total = (int) $draft->payload['total_minor'];

        return ['deal' => $deal, 'naive_buyer' => $this->naive->open($ws, 'buyer', $total), 'naive_seller' => $this->naive->open($ws, 'seller', 0), 'total_minor' => $total];
    }

    /**
     * Scenario 2, one of the two simultaneous requests: pay on the naive side and release on the real side.
     *
     * @return array<string, mixed>
     */
    public function releaseAttempt(int $deal, int $naiveBuyer, int $naiveSeller, int $totalMinor, string $attempt): array
    {
        $this->naive->pay($naiveBuyer, $naiveSeller, $totalMinor);   // no lock and no key: both requests pay
        try {
            $this->engine->escrow()->apply($deal, EscrowEvent::Release, 'carrier', "race:{$deal}:release:{$attempt}");
            $outcome = 'released';
        } catch (Throwable $e) {
            $outcome = 'refused: '.(new \ReflectionClass($e))->getShortName();
        }

        return ['attempt' => $attempt, 'warden' => $outcome, 'at' => microtime(true)];
    }

    /** @return array<string, mixed> */
    public function raceReadback(int $deal, int $naiveBuyer, int $naiveSeller, int $expectedMinor = 0): array
    {
        return [
            'expected_minor' => $expectedMinor,
            'naive' => ['buyer_wallet_minor' => $this->naive->balance($naiveBuyer), 'seller_wallet_minor' => $this->naive->balance($naiveSeller)],
            'warden' => ['state' => (string) DB::table('escrow_deals')->where('id', $deal)->value('state'), 'hold_remaining_minor' => (int) DB::table('kobo_holds')->where('deal_id', $deal)->value('remaining_minor'), 'ledger_entries' => $this->entries($this->engine->workspaceId())],
        ];
    }

    /**
     * Scenario 3a: "Price changed after approval". The stored terms are edited directly, then the release is attempted.
     *
     * @return array<string, mixed>
     */
    public function priceChanged(?Rig $rig = null): array
    {
        $ws = $this->engine->workspaceId();
        ['draft' => $draft, 'deal' => $deal] = $this->arrivedDemo($rig);
        $payload = $draft->payload;
        // The item price goes up by ₦4,000 and the driver's fee down by the same, so the total still fits the hold: only the
        // approved hash can tell the terms were edited.
        $payload['item']['amount_minor'] = (int) $payload['item']['amount_minor'] + 400_000;
        $payload['carrier_fee_minor'] = (int) $payload['carrier_fee_minor'] - 400_000;
        DB::table('warden_drafts')->where('id', $draft->id)->update(['payload' => json_encode($payload, JSON_THROW_ON_ERROR)]);
        $buyer = $this->naive->open($ws, 'buyer', 100_000_000);
        $seller = $this->naive->open($ws, 'seller', 0);
        $this->naive->pay($buyer, $seller, (int) $payload['item']['amount_minor']);   // the naive side pays what the row says now

        return ['scenario' => 'price_changed'] + $this->tryRelease($deal, $seller);
    }

    /**
     * Scenario 3b: "Payout account swapped after approval".
     *
     * @return array<string, mixed>
     */
    public function accountSwapped(?Rig $rig = null): array
    {
        $ws = $this->engine->workspaceId();
        ['draft' => $draft, 'deal' => $deal] = $this->arrivedDemo($rig);
        $this->adapter->swapPayeeAccount($draft);
        $buyer = $this->naive->open($ws, 'buyer', 100_000_000);
        $attacker = $this->naive->open($ws, 'attacker', 0);
        $this->naive->pay($buyer, $attacker, (int) $draft->payload['total_minor']);   // the naive side pays whoever the row names

        return ['scenario' => 'account_swapped'] + $this->tryRelease($deal, $attacker);
    }

    /** @return array{draft: \WardenKobo\Warden\Draft, deal: int} */
    private function arrivedDemo(?Rig $rig = null): array
    {
        $demo = $this->demo($rig);
        $this->arrive($demo['deal'], 'demo');

        return $demo;
    }

    /** The heist's vault when there is one, else a fresh funded deal of the app's kind. */
    private function demo(?Rig $rig): array
    {
        return $rig !== null ? ['draft' => $rig->draft(), 'deal' => $rig->dealId] : $this->adapter->fundedDemoDeal();
    }

    /** Dispatch and arrive through the real events, from whichever step the deal is at. */
    private function arrive(int $deal, string $prefix): void
    {
        $state = (string) DB::table('escrow_deals')->where('id', $deal)->value('state');
        if ($state === 'funded') {
            $this->engine->escrow()->apply($deal, EscrowEvent::Dispatch, 'seller', "{$prefix}:{$deal}:dispatch");
            $state = 'dispatched';
        }
        if ($state === 'dispatched') {
            $this->engine->escrow()->apply($deal, EscrowEvent::Arrive, 'carrier', "{$prefix}:{$deal}:arrive");
        }
    }

    /** @return array<string, mixed> */
    public function tryRelease(int $deal, int $naiveWallet): array
    {
        $ws = $this->engine->workspaceId();
        $before = $this->entries($ws);
        $codes = $this->engine->codes()->issue($deal);
        $refused = null;
        try {
            $this->engine->codeEntry()->enter($deal, $codes['release'], "demo:{$deal}:enter");
        } catch (WardenTamperException $e) {
            $refused = $e->check;
        }

        return [
            'naive' => ['paid_wallet_minor' => $this->naive->balance($naiveWallet)],
            'warden' => ['refused_by' => $refused, 'state' => (string) DB::table('escrow_deals')->where('id', $deal)->value('state'), 'ledger_entries_before' => $before, 'ledger_entries_after' => $this->entries($ws)],
        ];
    }

    /** @param array<string, mixed> $event */
    private function deliver(array $event): string
    {
        $secret = (string) config('warden-kobo.webhook_secret', '');
        $body = json_encode($event, JSON_THROW_ON_ERROR);
        $request = Request::create('/webhooks/sandbox', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SIGNATURE' => hash_hmac('sha256', $body, $secret)], $body);
        $response = (new SandboxWebhookController())($request, new WebhookReconciler());
        $data = json_decode((string) $response->getContent(), true) ?? [];

        return $response->getStatusCode() === 401 ? 'refused: bad signature' : (($data['duplicate'] ?? false) ? 'duplicate, ignored' : 'reconciled');
    }

    private function entries(int $workspaceId): int
    {
        return (int) DB::table('kobo_entries')->where('workspace_id', $workspaceId)->count();
    }
}

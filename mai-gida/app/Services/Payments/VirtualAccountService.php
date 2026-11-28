<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\VirtualAccountInterface;
use App\Models\Letting;
use App\Models\RefundTask;
use App\Models\TransferReceipt;
use App\Models\VirtualAccount;
use App\Services\Lettings\DoubleLettingException;
use App\Services\Lettings\LettingRefusedException;
use App\Services\Lettings\LettingService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Inbox\Notifier;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;

/**
 * NIP checkout (MG-R6, design §4 step 3, realism R-06): issue one dedicated virtual account per letting and settle
 * `charge.success` webhooks idempotently.
 *
 * A real bank transfer is never "no money was taken in". Every transfer is a receipt. Part payments wait as the letting's
 * pending balance (an app record, not a ledger row) until the exact hold total is in; only then does the tenant's
 * `PartyGate::approve` (inside `LettingService::fund`) place the Kobo hold. Money that cannot fund the hold becomes an
 * open refund task and an inbox notice naming the amount: underpaid (the account closed with a part payment in it),
 * overpaid (the excess) and paid_late (it arrived after the account closed, or after the letting was funded).
 */
final class VirtualAccountService
{
    public function __construct(
        private readonly VirtualAccountInterface $accounts,
        private readonly LettingService $lettings,
    ) {}

    /** Hours an account lasts (config `mai-gida.payments.account_hours`, 24); asking again restarts the count. */
    private function lifetimeHours(): int
    {
        return (int) config('mai-gida.payments.account_hours', 24);
    }

    /**
     * Issue the letting's dedicated NIP account: the open one while it lasts (its countdown restarts because the tenant
     * asked again), else a fresh one. An account that ran out is closed first, which refunds any part payment left in it.
     */
    public function issueFor(Letting $letting): VirtualAccount
    {
        // Nothing to pay once it is paid, and no account for a flat another letting already holds (refused before any money moves).
        if ($letting->deal_id !== null) {
            throw LettingRefusedException::alreadyFunded();
        }
        $this->lettings->assertFlatFree($letting);

        // R-09: someone must confirm the keys on site. With no agent that is a named caretaker (a linked carrier on a
        // ₦0 fee); the landlord cannot hold that role. Refused before any money is asked for.
        if ($letting->agent_user_id === null) {
            throw new LettingRefusedException('no_caretaker', [[
                'code' => 'no_caretaker',
                'message' => 'Name a caretaker before payment: the person who hands over the keys and enters the code. The landlord links them in Settings, Your letting agent, with a ₦0 fee.',
            ]]);
        }

        $now = Clocks::forWorkspace((int) $letting->workspace_id)->now();
        $this->closeExpired($letting);
        // The account never outlives the deed it pays (the deed lasts config `warden-kobo.draft_ttl_hours` from drafting,
        // 336 in MaiGida), so money after that is paid_late, not a failed fund.
        $deedEnds = $this->lettings->openDraft($letting)->expiresAt;
        if (! $now->lessThan($deedEnds)) {
            throw new LettingRefusedException('deed_expired', [[
                'code' => 'deed_expired',
                'message' => 'This deed has expired, so it can no longer be paid. Ask the landlord or agent to send the letting again.',
            ]]);
        }
        $until = fn (): string => $now->addHours($this->lifetimeHours())->min($deedEnds)->toIso8601String();

        $open = VirtualAccount::query()->where('letting_id', $letting->id)->where('status', 'pending')->first();
        if ($open !== null) {
            $open->update(['expires_at' => $until()]);

            return $open->refresh();
        }

        $attempt = VirtualAccount::query()->where('letting_id', $letting->id)->count();
        $issued = $this->accounts->issue((int) $letting->workspace_id, (int) $letting->id, (int) $letting->total_hold_minor, $attempt);

        return VirtualAccount::query()->create([
            'workspace_id' => $letting->workspace_id,
            'letting_id' => $letting->id,
            'bank_name' => $issued->bankName,
            'account_number' => $issued->accountNumber,
            'account_name' => $issued->accountName,
            'expected_minor' => (int) $letting->total_hold_minor,
            'provider_ref' => $issued->providerRef,
            'status' => 'pending',
            'expires_at' => $until(),
        ]);
    }

    private function isExpired(VirtualAccount $va, CarbonImmutable $now): bool
    {
        return $va->expires_at !== null && $now->greaterThanOrEqualTo(CarbonImmutable::parse((string) $va->expires_at));
    }

    /**
     * Close the letting's open account if its time is up. A part payment left in it is the underpaid state: it becomes a
     * refund task and the tenant is told the amount. Safe to call at any time and from the sweeper (it acts once).
     */
    public function closeExpired(Letting $letting): void
    {
        DB::transaction(function () use ($letting): void {
            $now = Clocks::forWorkspace((int) $letting->workspace_id)->now();
            $va = VirtualAccount::query()->where('letting_id', $letting->id)->where('status', 'pending')->lockForUpdate()->first();
            if ($va === null || ! $this->isExpired($va, $now)) {
                return;
            }
            $va->update(['status' => 'expired']);

            $pending = $this->pendingMinor((int) $letting->id);
            if ($pending > 0) {
                TransferReceipt::query()->where('letting_id', $letting->id)->where('outcome', 'pending')->update(['outcome' => 'refund_due']);
                $this->refund($letting, $pending, 'underpaid', 'transfer_underpaid');
            }
        });
    }

    /** Every open account that ran out, in this workspace's own clock (the scheduled sweep). */
    public function closeAllExpired(): int
    {
        $closed = 0;
        foreach (VirtualAccount::query()->where('status', 'pending')->orderBy('id')->get() as $va) {
            $letting = Letting::query()->find((int) $va->letting_id);
            if ($letting !== null) {
                $this->closeExpired($letting);
                $closed += VirtualAccount::query()->whereKey($va->id)->where('status', 'expired')->count();
            }
        }

        return $closed;
    }

    /** Money from the tenant is sitting on this letting: a part payment waiting, or a refund still owed. */
    public function hasMoneyIn(Letting $letting): bool
    {
        return $this->pendingMinor((int) $letting->id) > 0
            || RefundTask::query()->where('letting_id', $letting->id)->where('status', 'open')->exists();
    }

    /** The newest account the letting has, open or closed. */
    public function latestAccount(Letting $letting): ?VirtualAccount
    {
        return VirtualAccount::query()->where('letting_id', $letting->id)->orderByDesc('id')->first();
    }

    /** Kobo received into the letting's balance and not yet applied or returned. */
    public function pendingMinor(int $lettingId): int
    {
        return (int) TransferReceipt::query()->where('letting_id', $lettingId)->where('outcome', 'pending')->sum('amount_minor');
    }

    /**
     * What the transfer screen shows (R-06): `state` is awaiting | partial | paid | underpaid | refund_due, the pending and remaining
     * kobo, when the account closes, and every open refund with its amount.
     *
     * @return array<string, mixed>
     */
    public function transferStatus(Letting $letting): array
    {
        return $letting->memoized('transfer_status', fn (): array => $this->buildTransferStatus($letting));
    }

    /** @return array<string, mixed> */
    private function buildTransferStatus(Letting $letting): array
    {
        $expected = (int) $letting->total_hold_minor;
        $pending = (int) $letting->memoized('pending_minor', fn (): int => $this->pendingMinor((int) $letting->id));
        $va = $letting->memoized('virtual_account', fn (): ?VirtualAccount => VirtualAccount::query()->where('letting_id', $letting->id)->orderByDesc('id')->first());
        $refunds = $letting->memoized('refunds', fn () => RefundTask::query()->where('letting_id', $letting->id)->orderBy('id')->get());

        $state = match (true) {
            $letting->deal_id !== null => 'paid',
            $pending > 0 => 'partial',
            $refunds->contains(fn (RefundTask $r): bool => $r->reason === 'cannot_fund' && $r->status === 'open') => 'refund_due',
            $refunds->contains(fn (RefundTask $r): bool => $r->reason === 'underpaid' && $r->status === 'open') => 'underpaid',
            default => 'awaiting',
        };
        $fmt = fn (int $minor): string => NairaFormatter::format(Money::kobo($minor));

        return [
            'state' => $state,
            'expected_minor' => $expected,
            'pending_minor' => $pending,
            'pending_display' => $fmt($pending),
            'remaining_minor' => $letting->deal_id !== null ? 0 : max(0, $expected - $pending),
            'remaining_display' => $fmt($letting->deal_id !== null ? 0 : max(0, $expected - $pending)),
            'account_status' => $va?->status,
            'expires_at' => $va?->expires_at === null || $va->status !== 'pending' ? null : CarbonImmutable::parse((string) $va->expires_at)->toIso8601String(),
            // One sentence for the refund_due screen, so the app need not stitch lines together; null in every other state.
            'refund_message' => $state === 'refund_due'
                ? $fmt((int) $refunds->where('reason', 'cannot_fund')->where('status', 'open')->sum('amount_minor')).' could not be used because another tenancy now holds the flat. All of it will be returned to you.'
                : null,
            'refunds' => $refunds->map(fn (RefundTask $r): array => [
                'reason' => (string) $r->reason, 'status' => (string) $r->status,
                'amount_minor' => (int) $r->amount_minor, 'amount_display' => $fmt((int) $r->amount_minor),
            ])->values()->all(),
        ];
    }

    /**
     * Settle one `charge.success` delivery. The receipt row is unique on the provider's event id: a replay of the same
     * event is a no-op (MG-R6.2, R4.6). A different transfer is added to the letting's pending balance; when the balance
     * reaches the exact hold total the hold is placed once, and anything above the total is refunded.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function settleChargeSuccess(array $payload): array
    {
        if ((string) ($payload['event'] ?? '') !== 'charge.success') {
            return ['credited' => false, 'reason' => 'event_ignored'];
        }

        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $va = VirtualAccount::query()->where('provider_ref', (string) ($data['reference'] ?? ''))->first();
        if ($va === null) {
            return ['credited' => false, 'reason' => 'unknown_reference'];
        }
        $amount = (int) ($data['amount'] ?? 0);
        if ($amount <= 0) {
            return ['credited' => false, 'reason' => 'amount_invalid'];
        }

        return DB::transaction(function () use ($va, $data, $amount): array {
            // Serialise every transfer for this letting: two webhooks cannot both read the same balance.
            $letting = Letting::query()->whereKey((int) $va->letting_id)->lockForUpdate()->firstOrFail();
            $eventId = 'charge.success:'.(string) ($data['id'] ?? '');
            $now = Clocks::forWorkspace((int) $va->workspace_id)->now();

            if (TransferReceipt::query()->where('provider_event_id', $eventId)->exists()) {
                return ['credited' => false, 'reason' => 'duplicate'];
            }

            $this->closeExpired($letting);
            $va->refresh();
            $receipt = fn (string $outcome): TransferReceipt => TransferReceipt::query()->create([
                'workspace_id' => $va->workspace_id, 'letting_id' => $letting->id, 'virtual_account_id' => $va->id,
                'provider_event_id' => $eventId, 'amount_minor' => $amount, 'outcome' => $outcome,
                'source_bank_last4' => $this->senderLast4($data),
            ]);
            $fmt = fn (int $minor): string => NairaFormatter::format(Money::kobo($minor));

            // The letting is already paid for: this is money it does not need.
            if ($letting->deal_id !== null) {
                $receipt('excess');
                $this->refund($letting, $amount, 'overpaid', 'transfer_overpaid');

                return ['credited' => false, 'reason' => 'overpaid', 'refund_minor' => $amount, 'message' => "The letting was already paid for. The {$fmt($amount)} you sent will be returned to you."];
            }

            // The account closed before this transfer arrived. The bank took the money; it is sent back.
            if ($va->status === 'expired') {
                $receipt('late');
                $this->refund($letting, $amount, 'paid_late', 'transfer_late');

                return ['credited' => false, 'reason' => 'paid_late', 'refund_minor' => $amount, 'message' => "This account closed after {$this->lifetimeHours()} hours. The {$fmt($amount)} you sent will be returned to you. Open the payment screen again to get a new account."];
            }

            $expected = (int) $va->expected_minor;
            $balance = $this->pendingMinor((int) $letting->id) + $amount;

            if ($balance < $expected) {
                $receipt('pending');
                $this->tell($letting, 'transfer', 'transfer_partial', ['amount' => $fmt($amount), 'received' => $fmt($balance), 'remaining' => $fmt($expected - $balance)]);

                return ['credited' => false, 'reason' => 'partial', 'pending_minor' => $balance, 'remaining_minor' => $expected - $balance, 'letting_ref' => (string) $letting->ref];
            }

            // The exact total is in. If the flat can no longer be held (another tenancy took it while this one waited), the
            // bank still has the money: every part of it is returned, and the bank is answered 200 so it stops retrying.
            try {
                $this->lettings->fund(WkUser::query()->findOrFail($letting->tenant_user_id), $letting);
            } catch (DoubleLettingException|LettingRefusedException $e) {
                $receipt('refund_due');
                TransferReceipt::query()->where('letting_id', $letting->id)->where('outcome', 'pending')->update(['outcome' => 'refund_due']);
                $va->update(['status' => 'expired']);
                $this->refund($letting, $balance, 'cannot_fund', 'transfer_unfundable');

                return ['credited' => false, 'reason' => $e instanceof DoubleLettingException ? 'double_letting' : $e->reason, 'refund_minor' => $balance, 'message' => "This letting can no longer be paid. The {$fmt($balance)} you sent will be returned to you."];
            }

            $receipt('applied');
            TransferReceipt::query()->where('letting_id', $letting->id)->where('outcome', 'pending')->update(['outcome' => 'applied']);
            $va->forceFill(['provider_event_id' => $eventId, 'status' => 'funded', 'funded_at' => $now->toIso8601String()])->save();

            $excess = $balance - $expected;
            if ($excess > 0) {
                $this->refund($letting, $excess, 'overpaid', 'transfer_overpaid');
            }

            return ['credited' => true, 'letting_ref' => (string) $letting->ref] + ($excess > 0 ? ['refund_minor' => $excess] : []);
        });
    }

    /** The last four digits of the sender's account when the provider's notice names it, else null. Nothing longer is kept. @param array<string, mixed> $data */
    private function senderLast4(array $data): ?string
    {
        $account = is_array($data['authorization'] ?? null) ? (string) ($data['authorization']['sender_bank_account_number'] ?? '') : '';

        return preg_match('/(\d{4})$/', $account, $m) === 1 ? $m[1] : null;
    }

    private function refund(Letting $letting, int $amount, string $reason, string $notice): void
    {
        RefundTask::query()->create([
            'workspace_id' => $letting->workspace_id, 'letting_id' => $letting->id, 'amount_minor' => $amount, 'reason' => $reason, 'status' => 'open',
        ]);
        $this->tell($letting, 'refund', $notice, ['amount' => NairaFormatter::format(Money::kobo($amount))]);
    }

    /** @param array<string, scalar|null> $params */
    private function tell(Letting $letting, string $kind, string $key, array $params): void
    {
        $tenant = WkUser::query()->find((int) $letting->tenant_user_id);
        if ($tenant !== null) {
            (new Notifier)->to($tenant, $kind, $key, $params + ['place' => (string) $letting->ref], $letting->deal_id === null ? null : (int) $letting->deal_id, 'member');
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\VirtualAccountInterface;
use App\Models\Letting;
use App\Models\VirtualAccount;
use App\Services\Lettings\LettingService;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;

/**
 * NIP checkout (MG-R6, design §4 step 3): issue one dedicated virtual account per letting and settle
 * `charge.success` webhooks idempotently — the unique `provider_event_id` claim credits the hold at
 * most once, and the actual crediting is the tenant's `PartyGate::approve` inside `LettingService`.
 */
final class VirtualAccountService
{
    public function __construct(
        private readonly VirtualAccountInterface $accounts,
        private readonly LettingService $lettings,
    ) {}

    /** An account is good for this long; after it the tenant asks for a fresh one (owner/conductor ruling 27 Nov 2026). */
    public const LIFETIME_MINUTES = 30;

    /** Issue the letting's dedicated NIP account: the open one while it lasts, else a fresh one (an old one is marked expired). */
    public function issueFor(Letting $letting): VirtualAccount
    {
        $now = Clocks::forWorkspace((int) $letting->workspace_id)->now();
        $open = VirtualAccount::query()
            ->where('letting_id', $letting->id)
            ->where('status', 'pending')
            ->first();
        if ($open !== null && ! $this->isExpired($open, $now)) {
            return $open;
        }
        $open?->update(['status' => 'expired']);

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
            'expires_at' => $now->addMinutes(self::LIFETIME_MINUTES)->toIso8601String(),
        ]);
    }

    private function isExpired(VirtualAccount $va, \Carbon\CarbonInterface $now): bool
    {
        return $va->expires_at !== null && $now->greaterThanOrEqualTo(\Carbon\CarbonImmutable::parse((string) $va->expires_at));
    }

    /**
     * Settle one `charge.success` delivery. The claim is a single conditional UPDATE on the unique
     * `provider_event_id`: the first delivery wins and funds the hold, every replay of the same
     * event (or any later event for an already-funded account) is a no-op (MG-R6.2, R4.6).
     *
     * @param  array<string, mixed>  $payload
     * @return array{credited: bool, reason?: string, letting_ref?: string}
     */
    public function settleChargeSuccess(array $payload): array
    {
        if ((string) ($payload['event'] ?? '') !== 'charge.success') {
            return ['credited' => false, 'reason' => 'event_ignored'];
        }

        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $va = VirtualAccount::query()
            ->where('provider_ref', (string) ($data['reference'] ?? ''))
            ->first();

        if ($va === null) {
            return ['credited' => false, 'reason' => 'unknown_reference'];
        }

        $now = Clocks::forWorkspace((int) $va->workspace_id)->now();
        if ($va->status === 'expired' || ($va->status === 'pending' && $this->isExpired($va, $now))) {
            $va->update(['status' => 'expired']);

            return ['credited' => false, 'reason' => 'account_expired', 'message' => 'This account expired after 30 minutes and no money was taken in. Open the payment screen again to get a new account, then send the transfer to that one.'];
        }

        // The transfer must be the exact hold total in integer kobo — no partial NIP credit pretends.
        if ((int) ($data['amount'] ?? 0) !== (int) $va->expected_minor) {
            return ['credited' => false, 'reason' => 'amount_mismatch'];
        }

        $credited = DB::transaction(function () use ($va, $data): bool {
            // Atomic idempotency claim: only the first delivery flips the row.
            $claimed = VirtualAccount::query()
                ->whereKey((int) $va->id)
                ->whereNull('provider_event_id')
                ->update([
                    'provider_event_id' => 'charge.success:'.(string) ($data['id'] ?? ''),
                    'status' => 'funded',
                    'funded_at' => Clocks::forWorkspace($va->workspace_id)->now()->toIso8601String(),
                ]);
            if ($claimed === 0) {
                return false;
            }

            $letting = $va->letting()->firstOrFail();
            $this->lettings->fund(WkUser::query()->findOrFail($letting->tenant_user_id), $letting);

            return true;
        });

        return $credited
            ? ['credited' => true, 'letting_ref' => (string) $va->letting->refresh()->ref]
            : ['credited' => false, 'reason' => 'duplicate'];
    }
}

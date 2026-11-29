<?php

declare(strict_types=1);

namespace App\Services\Disputes;

use App\Models\Letting;
use App\Services\Ai\DisputeSummarizerInterface;
use App\Services\Handover\ReceiptService;
use App\Services\Lettings\LettingRefusedException;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use WardenKobo\Auth\WkUser;
use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Parties\PartyGate;

/**
 * The human dispute path (MG-R7.4, design §4 step 5): the tenant opens a dispute in `arrived` with
 * optional photo/video evidence, the letting moves to `disputed_pending_resolution` (clocks stopped,
 * hold frozen), and a person — the resolver — allocates exact integer kobo summing to the remaining
 * hold. Both moves go through `PartyGate`.
 */
final class DisputeService
{
    public function __construct(
        private readonly ReceiptService $receipts,
        private readonly DisputeEvidence $evidence,
        private readonly DisputeSummarizerInterface $summaries,
    ) {}

    /**
     * @param  list<array{type: string, key: string}>  $evidence
     * @param  list<string>  $reasons  `DisputeReason` values the tenant ticked
     * @return array<string, mixed>
     */
    public function open(WkUser $tenant, Letting $letting, array $evidence = [], array $reasons = []): array
    {
        $result = $this->gate()->apply($tenant, $this->deal($letting), EscrowEvent::Dispute, $this->key($letting, 'dispute'));

        // Fix 10: remember whether the tenant had confirmed the keys when the dispute opened, for the person deciding.
        DB::table('lettings')->where('id', $letting->id)->update(['dispute_arrival_unconfirmed' => DB::raw('(tenant_keys_received_at IS NULL)')]);
        $this->evidence->record($letting, $evidence);
        $this->evidence->recordReasons($letting, $reasons);

        return $result;
    }

    /**
     * The resolver's exact-sum split (MG-R7.4, MGP9): a total that is not the remaining hold is refused
     * by the package with zero ledger rows. `confirm_new_account` carries the payee roles whose payout
     * account changed and which the person confirmed.
     *
     * @param  array{buyer: int, seller: int, carrier: int, platform: int, confirm_new_account?: list<string>}  $allocation
     * @return array<string, mixed>
     */
    public function resolve(WkUser $resolver, Letting $letting, array $allocation): array
    {
        $result = $this->gate()->apply($resolver, $this->deal($letting), EscrowEvent::Resolve, $this->key($letting, 'resolve'), $allocation);

        $this->receipts->issueFor($letting); // MG-R7.5: a resolved letting also gets its receipt

        return $result;
    }

    /** @return list<string> */
    public function reasonsFor(Letting $letting): array
    {
        return $this->evidence->reasonsFor($letting);
    }

    /** @return list<array{type: string, key: string}> */
    public function evidenceFor(Letting $letting): array
    {
        return $this->evidence->for($letting);
    }

    /** @return list<string> three neutral bullets, for the human resolver only (MG-R9.3d) */
    public function summary(Letting $letting): array
    {
        return $this->summaries->summarize($letting);
    }

    private function gate(): PartyGate
    {
        return app(PartyGate::class);
    }

    private function deal(Letting $letting): Deal
    {
        if ($letting->deal_id === null) {
            throw LettingRefusedException::notFunded();
        }

        return Deal::find((int) $letting->workspace_id, (int) $letting->deal_id)
            ?? throw new RuntimeException("deal {$letting->deal_id} not found in workspace {$letting->workspace_id}");
    }

    private function key(Letting $letting, string $step): string
    {
        return "letting:{$letting->ref}:{$step}";
    }
}

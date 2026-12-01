<?php

declare(strict_types=1);

namespace App\Services\Handover;

use App\Models\LandlordKycCheck;
use App\Models\Letting;
use App\Models\Listing;
use App\Services\Renewal\RenewalService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\DealState;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;

/**
 * MG-R7.5, design §4 step 5: a letting that reached `completed_released` or `resolved` gets a stamped
 * PDF tenancy receipt (property, parties, masked payout account, amounts in Naira, deed fingerprint)
 * and a Year-2 direct renewal reminder. Idempotent: one receipt and one reminder per letting, however
 * often the outcome is replayed.
 */
final class ReceiptService
{
    /** Where a letting's stamped receipt lives on the app's own disk. */
    public const DIR = 'receipts';

    /** The disk receipts live on: config `mai-gida.receipts.disk` (`local` by default, `s3` on Lambda). */
    public static function disk(): string
    {
        return (string) config('mai-gida.receipts.disk', 'local');
    }

    public function __construct(private readonly RenewalService $renewals) {}

    /**
     * @throws ReceiptNotDueException the letting has not reached a receipted state
     */
    public function issueFor(Letting $letting): Letting
    {
        $deal = $this->deal($letting);
        if (! in_array($deal->state, [DealState::CompletedReleased, DealState::Resolved], true)) {
            throw ReceiptNotDueException::becauseState($deal->state->value);
        }

        if ($letting->receipt_pdf_key === null) {
            Storage::disk(self::disk())->put($this->path($letting), $this->render($letting, $deal));
            $letting->forceFill(['receipt_pdf_key' => $this->path($letting)])->save();
        }

        // The Year-2 reminder is scheduled in the same breath (MG-R7.5) and never duplicated.
        $this->renewals->schedule($letting);

        return $letting->refresh();
    }

    /** The stored receipt for a letting, or null when none was issued. */
    public function stored(Letting $letting): ?string
    {
        if ($letting->receipt_pdf_key === null || ! Storage::disk(self::disk())->exists((string) $letting->receipt_pdf_key)) {
            return null;
        }

        return (string) Storage::disk(self::disk())->get((string) $letting->receipt_pdf_key);
    }

    /**
     * Resolve a letting by its public ref, authorize the caller through `LettingPolicy` and hand back
     * the stamped PDF. Kept here rather than in the controller so the endpoint stays query-free
     * (R-soc) while the policy still owns the rule.
     */
    public function downloadFor(?WkUser $user, string $ref): Response
    {
        $letting = Letting::query()->where('ref', $ref)->firstOrFail();
        if ($user === null) {
            throw new AuthenticationException;
        }
        // A member who is not on the letting gets "not found", the same as every other read: no 403 that confirms the ref exists.
        if (! Gate::forUser($user)->allows('viewReceipt', $letting)) {
            throw new NotFoundHttpException('Not found.');
        }

        $pdf = $this->stored($letting);
        if ($pdf === null) {
            throw new NotFoundHttpException('No receipt has been issued for this letting.');
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename="%s-receipt.pdf"', $letting->ref),
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function path(Letting $letting): string
    {
        return self::DIR.'/'.$letting->ref.'.pdf';
    }

    public function serial(Letting $letting): string
    {
        return 'MG-RCPT-'.$letting->ref;
    }

    private function render(Letting $letting, Deal $deal): string
    {
        $listing = Listing::query()->find((int) $letting->listing_id);
        $masked = (string) (LandlordKycCheck::query()
            ->where('workspace_id', $letting->workspace_id)
            ->where('user_id', $letting->landlord_user_id)
            ->matched()
            ->orderByDesc('id')
            ->value('account_number_masked') ?? '');
        $deed = (string) (DB::table('warden_drafts')->where('id', $letting->draft_id)->value('payload_hash') ?? '');
        $released = $deal->state === DealState::CompletedReleased;
        $stamp = $released ? 'PAID IN FULL' : 'SETTLED BY RESOLVER';

        return StampedReceiptPdf::make(
            'MaiGida — annual rent escrow (Kaduna / Abuja / Lagos)',
            'MAIGIDA TENANCY RECEIPT',
            $this->serial($letting),
            [
                ['Tenant', $this->name($letting->tenant_user_id)],
                ['Landlord', $this->name($letting->landlord_user_id)],
                ['Agent', $letting->agent_user_id === null ? 'None — this letting was direct' : $this->name($letting->agent_user_id)],
                ['Property', (string) ($listing->title ?? '—')],
                ['Address', $listing === null ? '—' : sprintf('%s, %s, %s', $listing->street_address, $listing->city, $listing->state)],
                ['Tenancy', sprintf('%s to %s', $letting->tenancy_start_date->toDateString(), $letting->tenancy_end_date->toDateString())],
                ['Rent', NairaFormatter::format(Money::kobo((int) $letting->rent_minor))],
                ['Agency fee', NairaFormatter::format(Money::kobo((int) $letting->agency_fee_minor))],
                ['Legal fee', NairaFormatter::format(Money::kobo((int) $letting->legal_fee_minor))],
                ['Caution', NairaFormatter::format(Money::kobo((int) $letting->caution_minor))],
                ['Held in escrow', NairaFormatter::format(Money::kobo((int) $letting->total_hold_minor))],
                ['Landlord payout account', $masked],
                ['Deed fingerprint', $deed],
                ['Outcome', $released ? 'Released on the tenant\'s Release Code' : 'Shared by a person after a dispute'],
                ['State rule pack', sprintf('%s (v%d) — %s', $letting->state, (int) $letting->rule_pack_version, 'platform rule, not law')],
            ],
            [
                'The code that decided this handover was known only to the tenant; no code is ever stored, logged or printed.',
                'Nothing here is advice: the rent was held in escrow and paid out on the tenant\'s own code or a person\'s decision.',
            ],
            [
                'MAIGIDA',
                $stamp,
                Clocks::forWorkspace((int) $letting->workspace_id)->now()->format('j M Y'),
            ],
        );
    }

    private function name(int $userId): string
    {
        return (string) (WkUser::query()->whereKey($userId)->value('name') ?? '—');
    }

    private function deal(Letting $letting): Deal
    {
        if ($letting->deal_id === null) {
            throw new RuntimeException("letting {$letting->ref} has no funded deal");
        }

        return Deal::find((int) $letting->workspace_id, (int) $letting->deal_id)
            ?? throw new RuntimeException("deal {$letting->deal_id} not found in workspace {$letting->workspace_id}");
    }
}

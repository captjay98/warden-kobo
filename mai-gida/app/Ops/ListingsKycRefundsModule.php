<?php

declare(strict_types=1);

namespace App\Ops;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Ops\OpsContext;
use WardenKobo\Ops\OpsKpi;
use WardenKobo\Ops\OpsModule;

/**
 * The "Listings, KYC & Refunds" tab: listings and their verification, landlord bank checks (masked account only), property
 * proofs (no meter number, location or media key), payment receipts and open refund tasks. Each section is guarded by
 * Schema::hasTable and names a missing table on the page instead of failing it.
 */
final class ListingsKycRefundsModule implements OpsModule
{
    private const TABLES = ['listings', 'property_verifications', 'landlord_kyc_checks', 'transfer_receipts', 'refund_tasks'];

    public function key(): string
    {
        return 'listings';
    }

    public function label(): string
    {
        return __('ops.listings.title');
    }

    public function order(): int
    {
        return 50;
    }

    public function requiresAdmin(): bool
    {
        return false;
    }

    public function kpis(OpsContext $context): array
    {
        $cards = [];
        if (Schema::hasTable('listings')) {
            $cards[] = new OpsKpi(__('ops.listings.kpi_listings'), (string) DB::table('listings')->where('workspace_id', $context->workspaceId)->count());
        }
        if (Schema::hasTable('refund_tasks')) {
            $cards[] = new OpsKpi(__('ops.listings.kpi_refunds'), (string) DB::table('refund_tasks')->where('workspace_id', $context->workspaceId)->where('status', 'open')->count());
        }

        return $cards;
    }

    public function render(OpsContext $context, Request $request): View
    {
        $w = $context->workspaceId;
        $missing = array_values(array_filter(self::TABLES, fn (string $t): bool => ! Schema::hasTable($t)));
        $has = fn (string $t): bool => ! in_array($t, $missing, true);

        $listings = ! $has('listings') ? [] : DB::table('listings')->where('workspace_id', $w)->orderByDesc('id')->limit(50)
            ->get(['title', 'city', 'state', 'source', 'verification_status', 'rent_minor'])
            ->map(fn (object $l): array => [
                'title' => (string) $l->title, 'place' => $l->city.', '.$l->state, 'source' => (string) $l->source,
                'status' => (string) $l->verification_status, 'rent' => NairaFormatter::forConsole((int) $l->rent_minor),
            ])->all();

        $proofs = ! $has('property_verifications') ? [] : DB::table('property_verifications')->where('workspace_id', $w)->orderByDesc('id')->limit(50)
            ->get(['proof_type', 'disco', 'status', 'verified_at', 'created_at'])
            ->map(fn (object $p): array => ['type' => (string) $p->proof_type, 'disco' => $p->disco, 'status' => (string) $p->status, 'at' => (string) ($p->verified_at ?? $p->created_at)])->all();

        $kyc = ! $has('landlord_kyc_checks') ? [] : DB::table('landlord_kyc_checks')->where('workspace_id', $w)->orderByDesc('id')->limit(50)
            ->get(['bank', 'account_number_masked', 'account_name', 'provider', 'status', 'nin_verified_at'])
            ->map(fn (object $k): array => [
                'bank' => (string) $k->bank, 'account' => (string) $k->account_number_masked, 'name' => (string) $k->account_name,
                'provider' => (string) $k->provider, 'status' => (string) $k->status, 'nin' => $k->nin_verified_at !== null,
            ])->all();

        $receipts = ! $has('transfer_receipts') ? [] : DB::table('transfer_receipts')->where('workspace_id', $w)->orderByDesc('id')->limit(50)
            ->get(['provider_event_id', 'amount_minor', 'outcome', 'created_at'])
            ->map(fn (object $r): array => ['event' => (string) $r->provider_event_id, 'amount' => NairaFormatter::forConsole((int) $r->amount_minor), 'outcome' => (string) $r->outcome, 'at' => (string) $r->created_at])->all();

        $refunds = ! $has('refund_tasks') ? [] : DB::table('refund_tasks')->where('workspace_id', $w)->orderByDesc('id')->limit(50)
            ->get(['amount_minor', 'reason', 'status', 'paid_at', 'created_at'])
            ->map(fn (object $r): array => ['amount' => NairaFormatter::forConsole((int) $r->amount_minor), 'reason' => (string) $r->reason, 'status' => (string) $r->status, 'at' => (string) ($r->paid_at ?? $r->created_at)])->all();

        $seller = (string) config('roles.seller.label');

        return view('ops.listings', compact('missing', 'listings', 'proofs', 'kyc', 'receipts', 'refunds', 'seller'));
    }
}

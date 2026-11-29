<?php

declare(strict_types=1);

namespace App\Services\Lettings;

use App\Models\Letting;
use App\Models\RefundTask;
use App\Models\VirtualAccount;
use App\Services\Banks\BankDirectory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\Clocks;

/**
 * Reads, once for a whole list, what each letting's view would otherwise read one letting at a time (the deal row, the
 * transfer, the signed deed, the cancelled draft, the landlord's bank label), and hands each letting its own slice. A list of 50
 * lettings then costs a few dozen queries, not hundreds. The lettings must already be remembering (`beginMemo()`).
 */
final class LettingPrimer
{
    public function __construct(private readonly BankDirectory $banks) {}

    /**
     * @param  list<Letting>  $lettings
     * @param  Collection<int, object>  $listings  by id, the listing rows the board already read
     * @param  Collection<int, string>  $names  user id => name
     */
    public function prime(array $lettings, Collection $listings, Collection $names): void
    {
        if ($lettings === []) {
            return;
        }
        $ids = array_map(fn (Letting $l): int => (int) $l->id, $lettings);
        $dealIds = array_values(array_filter(array_map(fn (Letting $l): ?int => $l->deal_id === null ? null : (int) $l->deal_id, $lettings)));
        $draftIds = array_values(array_filter(array_map(fn (Letting $l): ?int => $l->draft_id === null ? null : (int) $l->draft_id, $lettings)));

        $deals = DB::table('escrow_deals')->whereIn('id', $dealIds)->get()->keyBy('id');
        $signed = DB::table('landlord_approvals')->whereIn('letting_id', $ids)->pluck('letting_id')->flip();
        $cancelled = DB::table('warden_drafts')->whereIn('id', $draftIds)->whereNotNull('cancelled_at')->pluck('id')->flip();
        $pending = DB::table('transfer_receipts')->whereIn('letting_id', $ids)->where('outcome', 'pending')->selectRaw('letting_id, sum(amount_minor) as total')->groupBy('letting_id')->pluck('total', 'letting_id');
        $accounts = VirtualAccount::query()->whereIn('letting_id', $ids)->orderByDesc('id')->get()->unique('letting_id')->keyBy('letting_id');
        $refunds = RefundTask::query()->whereIn('letting_id', $ids)->orderBy('id')->get()->groupBy('letting_id');
        $created = DB::table('lettings')->whereIn('id', $ids)->pluck('created_at', 'id'); // raw strings keep their offset (hold_months_estimate)
        $now = Clocks::forWorkspace((int) reset($lettings)->workspace_id)->now(); // one clock read for the whole list
        $labels = [];

        foreach ($lettings as $l) {
            $l->prime('now', $now);
            $l->prime('created_raw', $created[(int) $l->id] ?? null);
            $l->prime('deal_row', $l->deal_id === null ? null : $deals->get((int) $l->deal_id));
            $l->prime('deed_signed', $signed->has((int) $l->id));
            $l->prime('draft_cancelled', $l->draft_id !== null && $cancelled->has((int) $l->draft_id));
            $l->prime('pending_minor', (int) ($pending[(int) $l->id] ?? 0));
            $l->prime('virtual_account', $accounts->get((int) $l->id));
            $l->prime('refunds', $refunds->get((int) $l->id, new Collection));
            $listing = $listings->get((int) $l->listing_id);
            $l->prime('listing', $listing === null ? null : (object) ['unit_label' => $listing->unit_label, 'neighborhood' => $listing->neighborhood]);
            $l->prime('names', $names);
            if ($signed->has((int) $l->id)) { // a landlord's label is the same on every one of their lettings
                $labels[(int) $l->landlord_user_id] ??= $this->banks->maskedLabel((int) $l->landlord_user_id);
                $l->prime('payout_label', $labels[(int) $l->landlord_user_id]);
            }
        }
    }
}

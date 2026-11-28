<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\ListingStatus;
use App\Http\Requests\Api\StatesRequest;
use App\Models\Listing;
use App\Models\StateRulePack;
use Illuminate\Http\JsonResponse;

/** The 36 states and the FCT with the rule that applies in each (realism R-11). `default_rule` true means no state law is encoded. */
final class StateController extends ApiController
{
    public function index(StatesRequest $request): JsonResponse
    {
        // `include=counts`: the flats still available in each state, for the state picker. Held and let flats are not counted.
        $counts = $request->validated('include') === 'counts'
            ? Listing::query()->where('status', ListingStatus::Available->value)->selectRaw('state, count(*) as n')->groupBy('state')->pluck('n', 'state')
            : null;
        $states = StateRulePack::query()->where('state', '!=', 'NG_DEFAULT')->get()
            ->map(fn (StateRulePack $p): array => [
                'code' => (string) $p->state,
                'name' => $p->shortName(),
                'legal_status' => $p->legal_status->value,
                'default_rule' => (bool) $p->default_rule,
                'agency_cap_pct' => $p->capPercent((int) $p->agency_cap_bps),
            ] + ($counts === null ? [] : ['listings_count' => (int) ($counts[(string) $p->state] ?? 0)]))
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values()->all();

        return $this->envelope(['states' => $states]);
    }
}

<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Queries;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use WardenKobo\Escrow\DealState;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Ops\OpsContext;
use WardenKobo\Ops\OpsKpi;
use WardenKobo\Ops\OpsRegistry;

/** The Overview strip: held money, deal counts by state group, open drafts, then each module's cards. Integer arithmetic only. */
final class Kpis
{
    /** @return array{kpis: list<OpsKpi>, notes: list<string>} */
    public static function build(OpsContext $c, OpsRegistry $registry): array
    {
        $kpis = [];
        $notes = [];

        if (Schema::hasTable('kobo_holds')) {
            $held = (int) DB::table('kobo_holds')->where('workspace_id', $c->workspaceId)->where('status', 'active')->sum('remaining_minor');
            $kpis[] = new OpsKpi('Held', NairaFormatter::forRole($held), 'in active holds');
        } else {
            $notes[] = self::missing('kobo_holds');
        }

        if (Schema::hasTable('escrow_deals')) {
            $terminal = array_map(fn (DealState $s): string => $s->value, array_filter(DealState::cases(), fn (DealState $s): bool => $s->isTerminal()));
            $disputed = DealState::DisputedPendingResolution->value;
            $base = fn () => DB::table('escrow_deals')->where('workspace_id', $c->workspaceId);
            $kpis[] = new OpsKpi('Active', (string) $base()->whereNotIn('state', [...$terminal, $disputed])->count());
            $kpis[] = new OpsKpi('Disputed', (string) $base()->where('state', $disputed)->count());
            $kpis[] = new OpsKpi('Settled', (string) $base()->whereIn('state', $terminal)->count());
        } else {
            $notes[] = self::missing('escrow_deals');
        }

        if (Schema::hasTable('warden_drafts') && Schema::hasTable('warden_approvals')) {
            $open = DB::table('warden_drafts as d')->where('d.workspace_id', $c->workspaceId)
                ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('warden_approvals as a')->whereColumn('a.draft_id', 'd.id'))
                ->whereNull('d.cancelled_at')->where('d.expires_at', '>', $c->clock->now()->toIso8601String())->count();
            $kpis[] = new OpsKpi('Open drafts', (string) $open);
        } else {
            $notes[] = self::missing('warden_drafts');
        }

        foreach ($registry->modules() as $module) {
            if ($module->requiresAdmin() && ! $c->canAdminister) {
                continue;
            }
            array_push($kpis, ...$module->kpis($c));
        }

        return ['kpis' => $kpis, 'notes' => $notes];
    }

    public static function missing(string $table): string
    {
        return "Not available in this app: {$table} does not exist";
    }
}

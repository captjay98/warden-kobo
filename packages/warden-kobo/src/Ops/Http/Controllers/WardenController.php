<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use WardenKobo\Ops\Http\OpsAccessMiddleware;
use WardenKobo\Ops\OpsContext;
use WardenKobo\Ops\OpsRegistry;
use WardenKobo\Ops\Queries\DraftInspector;
use WardenKobo\Ops\Queries\HeistTelemetry;
use WardenKobo\Ops\Queries\Kpis;
use WardenKobo\Ops\Queries\McpCalls;

final class WardenController
{
    public function show(Request $request, OpsRegistry $registry): View
    {
        /** @var OpsContext $c */
        $c = $request->attributes->get(OpsAccessMiddleware::ATTRIBUTE);
        $notes = [];
        $section = function (string|array $tables, callable $load) use (&$notes): array {
            foreach ((array) $tables as $t) {
                if (! Schema::hasTable($t)) {
                    $notes[] = Kpis::missing($t);

                    return [];
                }
            }

            return $load();
        };

        return view('wk::ops.warden', [
            'ops' => $c, 'registry' => $registry, 'profile' => $registry->profile(), 'active' => 'warden',
            'drafts' => $section(['warden_drafts', 'warden_approvals'], fn () => DraftInspector::run($c)),
            'calls' => $section('mcp_calls', fn () => McpCalls::run($c->workspaceId)),
            'heist' => $section('wk_heist_attempts', fn () => HeistTelemetry::run($c->workspaceId)),
            'notes' => $notes,
        ]);
    }
}

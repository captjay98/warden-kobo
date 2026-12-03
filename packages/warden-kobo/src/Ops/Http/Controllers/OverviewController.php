<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use WardenKobo\Ops\Http\OpsAccessMiddleware;
use WardenKobo\Ops\OpsContext;
use WardenKobo\Ops\OpsRegistry;
use WardenKobo\Ops\Queries\AttentionQueue;
use WardenKobo\Ops\Queries\IntegritySweep;
use WardenKobo\Ops\Queries\Kpis;

final class OverviewController
{
    public function show(Request $request, OpsRegistry $registry): View
    {
        /** @var OpsContext $c */
        $c = $request->attributes->get(OpsAccessMiddleware::ATTRIBUTE);
        $kpis = Kpis::build($c, $registry);
        $attention = AttentionQueue::build($c);

        return view('wk::ops.overview', [
            'ops' => $c, 'registry' => $registry, 'profile' => $registry->profile(), 'active' => 'overview',
            'kpis' => $kpis['kpis'], 'attention' => $attention['items'], 'notes' => array_values(array_unique([...$kpis['notes'], ...$attention['notes']])),
            'integrity' => IntegritySweep::run($c->workspaceId),
        ]);
    }

    /** Same result as a GET; the button is for the person's intent. */
    public function verify(): RedirectResponse
    {
        return redirect()->route('warden-kobo.ops.overview')->with('ops_notice', 'Ledger re-verified.');
    }
}

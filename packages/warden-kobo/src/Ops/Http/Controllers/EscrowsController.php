<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use WardenKobo\Escrow\DealState;
use WardenKobo\Ops\Http\OpsAccessMiddleware;
use WardenKobo\Ops\OpsContext;
use WardenKobo\Ops\OpsRegistry;
use WardenKobo\Ops\Queries\EscrowDetail;
use WardenKobo\Ops\Queries\EscrowSearch;

final class EscrowsController
{
    public function index(Request $request, OpsRegistry $registry): View
    {
        /** @var OpsContext $c */
        $c = $request->attributes->get(OpsAccessMiddleware::ATTRIBUTE);
        $q = (string) $request->query('q', '');
        $state = (string) $request->query('state', '');

        return view('wk::ops.escrows', [
            'ops' => $c, 'registry' => $registry, 'profile' => $registry->profile(), 'active' => 'escrows',
            'rows' => EscrowSearch::run($c->workspaceId, $q, $state), 'q' => $q, 'state' => $state, 'states' => DealState::cases(),
        ]);
    }

    public function show(Request $request, OpsRegistry $registry, string $ref): View
    {
        /** @var OpsContext $c */
        $c = $request->attributes->get(OpsAccessMiddleware::ATTRIBUTE);
        $detail = EscrowDetail::find($c->workspaceId, $ref, $registry->profile());
        abort_if($detail === null, 404);

        return view('wk::ops.escrow', ['ops' => $c, 'registry' => $registry, 'profile' => $registry->profile(), 'active' => 'escrows', 'd' => $detail]);
    }
}

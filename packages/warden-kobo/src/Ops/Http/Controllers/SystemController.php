<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use WardenKobo\Ops\Actions\RunSweep;
use WardenKobo\Ops\Http\OpsAccessMiddleware;
use WardenKobo\Ops\OpsContext;
use WardenKobo\Ops\OpsRegistry;
use WardenKobo\Ops\Queries\Kpis;
use WardenKobo\Ops\Queries\SmsLog;
use WardenKobo\Ops\Queries\WebhookEvents;

final class SystemController
{
    public function show(Request $request, OpsRegistry $registry): View
    {
        /** @var OpsContext $c */
        $c = $request->attributes->get(OpsAccessMiddleware::ATTRIBUTE);
        $notes = [];
        $unmatched = $request->query('unmatched') === '1';
        $events = $payload = $sms = [];
        if (Schema::hasTable('webhook_events')) {
            $events = WebhookEvents::list($c->workspaceId, $unmatched);
            $event = $request->query('event');
            $payload = is_string($event) && ctype_digit($event) ? WebhookEvents::payload($c->workspaceId, (int) $event) : null;
        } else {
            $notes[] = Kpis::missing('webhook_events');
            $payload = null;
        }
        if (Schema::hasTable('sms_messages')) {
            $sms = SmsLog::run($c->workspaceId);
        } else {
            $notes[] = Kpis::missing('sms_messages');
        }

        return view('wk::ops.system', [
            'ops' => $c, 'registry' => $registry, 'profile' => $registry->profile(), 'active' => 'system',
            'events' => $events, 'payload' => $payload, 'sms' => $sms, 'unmatched' => $unmatched, 'notes' => $notes,
        ]);
    }

    public function sweep(Request $request): RedirectResponse
    {
        /** @var OpsContext $c */
        $c = $request->attributes->get(OpsAccessMiddleware::ATTRIBUTE);
        abort_unless($c->canAdminister, 403, __('wk::ops.system.sweep_admin_only', ['role' => app(OpsRegistry::class)->profile()->roleLabel('resolver')]));
        $done = RunSweep::run($c);

        return redirect()->route('warden-kobo.ops.system')->with('ops_notice', __('wk::ops.system.sweep_done', ['deals' => $done['deals'], 'sms' => $done['sms'], 'limit' => RunSweep::LIMIT]));
    }
}

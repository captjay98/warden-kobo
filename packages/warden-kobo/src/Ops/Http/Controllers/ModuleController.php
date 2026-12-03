<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use WardenKobo\Ops\Http\OpsAccessMiddleware;
use WardenKobo\Ops\OpsContext;
use WardenKobo\Ops\OpsRegistry;

final class ModuleController
{
    public function show(Request $request, OpsRegistry $registry, string $key): View
    {
        /** @var OpsContext $c */
        $c = $request->attributes->get(OpsAccessMiddleware::ATTRIBUTE);
        $module = $registry->module($key);
        abort_if($module === null, 404);
        abort_if($module->requiresAdmin() && ! $c->canAdminister, 403);

        return view('wk::ops.module', [
            'ops' => $c, 'registry' => $registry, 'profile' => $registry->profile(), 'active' => 'm:'.$key,
            'title' => $module->label(), 'body' => self::html($module->render($c, $request)),
        ]);
    }

    private static function html(View|string $body): string
    {
        return $body instanceof View ? $body->render() : $body;
    }
}

<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Http\Controllers;

use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use WardenKobo\Ops\Actions\ResolverGrants;
use WardenKobo\Ops\Http\OpsAccessMiddleware;
use WardenKobo\Ops\OpsContext;
use WardenKobo\Ops\OpsRegistry;
use WardenKobo\Ops\Queries\PeopleDirectory;

final class PeopleController
{
    public function index(Request $request, OpsRegistry $registry): View
    {
        /** @var OpsContext $c */
        $c = $request->attributes->get(OpsAccessMiddleware::ATTRIBUTE);
        $d = PeopleDirectory::build($c->workspaceId);

        return view('wk::ops.people', ['ops' => $c, 'registry' => $registry, 'profile' => $registry->profile(), 'active' => 'people', 'd' => $d, 'notes' => $d['notes']]);
    }

    public function permit(Request $request): RedirectResponse
    {
        $c = $this->admin($request);

        return $this->done(fn () => ResolverGrants::permit($c, (int) $request->input('user_id')), __('wk::ops.people.permitted', $this->r()), __('wk::ops.people.permitted_already', $this->r()));
    }

    public function withdraw(Request $request, int $id): RedirectResponse
    {
        $c = $this->admin($request);

        return $this->done(fn () => ResolverGrants::withdraw($c, $id), __('wk::ops.people.withdrawn', $this->r()), __('wk::ops.people.withdrawn_none'));
    }

    /** @return array{role: string} */
    private function r(): array
    {
        return ['role' => app(OpsRegistry::class)->profile()->roleLabel('resolver')];
    }

    private function admin(Request $request): OpsContext
    {
        /** @var OpsContext $c */
        $c = $request->attributes->get(OpsAccessMiddleware::ATTRIBUTE);
        abort_unless($c->canAdminister, 403, __('wk::ops.people.admin_only', $this->r()));

        return $c;
    }

    private function done(callable $act, string $changed, string $same): RedirectResponse
    {
        $back = redirect()->route('warden-kobo.ops.people');
        try {
            return $back->with('ops_notice', $act() ? $changed : $same);
        } catch (DomainException $e) {
            return $back->with('ops_error', $e->getMessage());
        }
    }
}

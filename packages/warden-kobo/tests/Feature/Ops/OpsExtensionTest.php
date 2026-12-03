<?php

declare(strict_types=1);

use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\Request;
use WardenKobo\Ops\OpsContext;
use WardenKobo\Ops\OpsKpi;
use WardenKobo\Ops\OpsModule;
use WardenKobo\Ops\OpsProfile;
use WardenKobo\Ops\OpsRegistry;
use WardenKobo\Tests\Support\OpsWorld;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

uses(DatabaseMigrations::class);

beforeEach(function () {
    $this->clock = OpsWorld::boot();
    $this->live = Workspace::live()->id;
});
afterEach(fn () => CurrentWorkspace::clear());

final class OpsTestModule implements OpsModule
{
    public function key(): string { return 'sample'; }
    public function label(): string { return 'Sample tab'; }
    public function order(): int { return 10; }
    public function requiresAdmin(): bool { return false; }
    public function kpis(OpsContext $context): array { return [new OpsKpi('Sample count', '7')]; }
    public function render(OpsContext $context, Request $request): View|string { return '<p>module body '.$context->workspaceId.'</p>'; }
}

it('has a neutral default profile', function () {
    expect(app(OpsRegistry::class)->profile()->appLabel)->toBe('Operations');
});

it('renders a registered module tab, its KPI card and its page', function () {
    app(OpsRegistry::class)->register(new OpsTestModule());
    app(OpsRegistry::class)->useProfile(new OpsProfile(appLabel: 'Sample app'));
    $staff = OpsWorld::user('member', $this->live, ['resolver' => null]);
    $this->actingAs($staff)->get('/ops')->assertOk()->assertSee('Sample tab')->assertSee('Sample count')->assertSee('Sample app');
    $this->actingAs($staff)->get('/ops/m/sample')->assertOk()->assertSee('module body '.$this->live, false);
    $this->actingAs($staff)->get('/ops/m/unknown')->assertNotFound();
});

it('keeps a module page behind the same gate', function () {
    app(OpsRegistry::class)->register(new OpsTestModule());
    $this->actingAs(OpsWorld::user('member', $this->live))->get('/ops/m/sample')->assertForbidden();
});

<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use WardenKobo\Auth\WkUser;
use WardenKobo\Demo\BreakIt;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Demo\NaiveWalletService;
use WardenKobo\Livewire\BreakItDrawer;
use WardenKobo\Warden\Draft;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

// Review finding (Nov 2026): a failed Break It scenario showed a judge the raw cURL error and the server's own address.
// The judge reads plain words; the detail goes to the log.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    $ws = Workspace::create(['name' => 'Ada']);
    CurrentWorkspace::set($ws->id);
    $this->user = WkUser::create(['name' => 'Ada', 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $ws->id]);
});
afterEach(fn () => CurrentWorkspace::clear());

it('a scenario that fails shows plain words, never the raw error, and logs the detail', function () {
    $raw = 'cURL error 28: Operation timed out after 20003 milliseconds for http://127.0.0.1:8001/mcp/waybill-safe';
    $adapter = new class($raw) implements BreakItAdapter {
        public function __construct(private string $raw) {}
        public function fundedDemoDeal(): array { throw new RuntimeException($this->raw); }
        public function swapPayeeAccount(Draft $draft): void {}
    };
    app()->instance(BreakIt::class, new BreakIt(app(Engine::class), $adapter, new NaiveWalletService()));
    Log::spy();

    $html = Livewire::actingAs($this->user)->test(BreakItDrawer::class)->call('duplicateWebhook')
        ->assertSee('That scenario could not run. Nothing was paid. Try again.')
        ->assertDontSee('cURL')->assertDontSee('127.0.0.1')->assertDontSee('8001')->html();

    expect($html)->not->toContain('curl.se');
    Log::shouldHaveReceived('warning')->withArgs(fn ($m, $ctx = []) => str_contains((string) $m, 'Break It') && str_contains(json_encode($ctx), 'cURL error 28'))->once();
});

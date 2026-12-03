<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(\WardenKobo\Demo\BreakItAdapter::class, \App\Deals\BreakItDemo::class);
        $this->app->bind(\WardenKobo\Demo\Hostile\HostileScript::class, \App\Deals\HostileDemo::class);
        // The sandbox webhook secret: the owner can set it; otherwise one is derived from the app key (sandbox only, R10.2).
        if ((string) config('warden-kobo.webhook_secret') === '') {
            config(['warden-kobo.webhook_secret' => hash_hmac('sha256', 'sandbox-webhook', (string) config('app.key'))]);
        }
        $this->app->bind(\WardenKobo\Workspace\SampleDealSeeder::class, \App\Catalog\SampleSeeder::class);
        // Warden re-checks the live payout accounts of a deal through this at execute time (design 5.3).
        // A member's payee ref is `user:{id}` (read from their saved account); the sandbox's seeded refs keep the app's own table (design 20.3).
        $this->app->singleton(\WardenKobo\Warden\PayoutAccountResolver::class, fn () => new \WardenKobo\Accounts\MemberPayoutAccountResolver(new \App\Escrow\PayoutAccounts()));
        $this->bindAgentClient();
        // Live conditions: every Warden built in this app re-reads the limit and the allowlist at commit time (R5.4).
        $this->app->bind(\App\Escrow\BudgetCapCondition::class);
        $this->app->bind(\App\Escrow\SupplierAllowlistCondition::class);
        $this->app->tag([\App\Escrow\BudgetCapCondition::class, \App\Escrow\SupplierAllowlistCondition::class], \WardenKobo\Warden\Warden::LIVE_CONDITIONS_TAG);
    }

    /** The model behind the agent is chosen by configuration, never by code (design 11): `http` (default) or `bedrock`. */
    public function bindAgentClient(): void
    {
        if ((string) config('inputrun.agent.driver', 'http') === 'bedrock') {
            // The AWS SDK is touched only inside AwsBedrockRuntime, and only when the driver is bedrock.
            if (! $this->app->bound(\App\Agent\BedrockRuntime::class)) {
                $this->app->singleton(\App\Agent\BedrockRuntime::class, fn () => new \App\Agent\AwsBedrockRuntime((string) config('inputrun.agent.region')));
            }
            $this->app->bind(\App\Agent\AgentClient::class, \App\Agent\BedrockConverseAgentClient::class);

            return;
        }
        $this->app->bind(\App\Agent\AgentClient::class, \App\Agent\HttpAgentClient::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Sign-up makes a farmer: a farm profile and the farm-gate grant (R22.5).
        \Illuminate\Support\Facades\Event::listen(\WardenKobo\Accounts\MemberRegistered::class, \App\Listeners\CreateFarmForNewMember::class);
        config(['warden-kobo.accounts.layout' => 'layouts.account']);
        // S1 (judge sign-up and sign-in) is drawn in the farm look; the package only supplies the form.
        // The landing at / is one static page for everyone (EDGE-R1.3), so a member lands on their own list after sign-in.
        config(['warden-kobo.accounts.home' => '/orders']);
        config(['warden-kobo.judge.layout' => 'layouts.judge', 'warden-kobo.judge.home' => '/console', 'warden-kobo.console.layout' => 'layouts.console']);
        config(['warden-kobo.console.roles' => $this->consoleRoles(), 'warden-kobo.console.default_role' => 'buyer']);
        config(['warden-kobo.console.new_deal_route' => 'chat']);
        config(['warden-kobo.demo.naive_mcp' => true]);
        config(['warden-kobo.connect' => ['path' => '/mcp/input-run', 'ability' => \App\Mcp\InputRunServer::ABILITY, 'server' => 'input-run', 'note' => 'Your AI cannot approve, even with the link.', 'member_note' => 'Your AI can search the Sample Feed Mill Catalog and draft orders for you, on your own orders only. It cannot approve, pay or see a code. You approve in this app. No real money moves in this sandbox.']]);
        \App\Mcp\InputRunServer::registerAs('input-run', \App\Mcp\InputRunServer::REVIEWED_TOOLS);
        $this->registerOps();
    }

    /** The shared ops panel at /ops: this app only names itself, its roles and its own links, and adds one tab. */
    private function registerOps(): void
    {
        $ops = $this->app->make(\WardenKobo\Ops\OpsRegistry::class);
        $ops->useProfile(new \WardenKobo\Ops\OpsProfile(
            appLabel: 'InputRun',
            entityLabel: __('ops.entity'),
            entityPlural: __('ops.entity_plural'),
            partyLabels: array_combine($roles = array_keys((array) config('roles')), array_map(fn (string $r): string => \App\Support\RoleLabel::for($r), $roles)),
            accent: 'brand',
            resolveUrl: fn (string $ref): string => route('orders.resolve', ['ref' => $ref], false),
            proofUrl: fn (int $proofId): string => \Illuminate\Support\Facades\URL::signedRoute('proofs.photo', ['proof' => $proofId]),
            homeUrl: '/orders',
        ));
        $ops->register(new \App\Ops\SupplierCatalogModule());
    }

    /**
     * The judge console's roles (design 12): labels from config/roles.php; the screen depends on the order's state. The
     * agent has its own tab (the chat), which is InputRun's extra panel.
     *
     * @return list<array{key: string, label: string, screens: array<string, array{0: string, 1: ?string}>, default: array{0: string, 1: ?string}}>
     */
    private function consoleRoles(): array
    {
        $label = fn (string $role): string => \App\Support\RoleLabel::for($role);
        $tracking = [\App\Livewire\OrderTracking::class, 'ref'];

        return [
            ['key' => 'proposer', 'label' => $label('proposer'), 'default' => [\App\Livewire\AgentChat::class, null], 'screens' => []],
            ['key' => 'buyer', 'label' => $label('buyer'), 'default' => $tracking, 'screens' => [
                'drafted' => [\App\Livewire\OrderApproval::class, 'token'],
                'arrived' => [\App\Livewire\FarmGate::class, 'ref'],
            ]],
            ['key' => 'seller', 'label' => $label('seller'), 'default' => $tracking, 'screens' => [
                'funded' => [\App\Livewire\MillDispatch::class, 'ref'],
                'return_at_origin' => [\App\Livewire\MillCollection::class, 'ref'],
            ]],
            ['key' => 'carrier', 'label' => $label('carrier'), 'default' => [\App\Livewire\HaulageJob::class, 'ref'], 'screens' => [
                'arrived' => [\App\Livewire\HaulageCode::class, 'ref'],
            ]],
            ['key' => 'origin', 'label' => $label('origin'), 'default' => [\App\Livewire\DepotReturn::class, 'ref'], 'screens' => []],
            ['key' => 'resolver', 'label' => $label('resolver'), 'default' => [\App\Livewire\ArbiterPanel::class, 'ref'], 'screens' => []],
        ];
    }
}

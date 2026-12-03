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
        // Warden re-checks the live payout accounts of a deal through this at execute time (design 5.3).
        $this->app->bind(\WardenKobo\Workspace\SampleDealSeeder::class, \App\Escrow\SandboxAccountsSeeder::class);
        // A member's payee ref is `user:{id}` (read from their saved account); the sandbox's seeded refs keep the app's own table (design 20.3).
        $this->app->singleton(\WardenKobo\Warden\PayoutAccountResolver::class, fn () => new \WardenKobo\Accounts\MemberPayoutAccountResolver(new \App\Escrow\PayoutAccounts()));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // S1 (judge sign-up and sign-in) is drawn in the waybill look; the package only supplies the form.
        config(['warden-kobo.accounts.layout' => 'layouts.account']);
        // The landing at / is one static page for everyone (EDGE-R1.3), so a member lands on their own list after sign-in.
        config(['warden-kobo.accounts.home' => '/deals']);
        config(['warden-kobo.judge.layout' => 'layouts.judge', 'warden-kobo.judge.home' => '/console', 'warden-kobo.console.layout' => 'layouts.console']);
        config(['warden-kobo.console.roles' => $this->consoleRoles()]);
        config(['warden-kobo.console.new_deal_route' => 'deals.create']);
        config(['warden-kobo.demo.naive_mcp' => true]);
        config(['warden-kobo.connect' => ['path' => '/mcp/waybill-safe', 'ability' => \App\Mcp\WaybillSafeServer::ABILITY, 'server' => 'waybill-safe', 'note' => 'Sandbox only: no real money moves. Anyone holding the buyer link can approve the deal, so share it only with the buyer; the token never can.', 'member_note' => 'Your AI can quote and draft deals for your own deals only, using your default accepted driver. It cannot approve, pay, claim a link or see a code. The buyer claims the link and approves in this app. No real money moves in this sandbox.']]);
        \App\Mcp\WaybillSafeServer::registerAs('waybill-safe', \App\Mcp\WaybillSafeServer::REVIEWED_TOOLS);
        $this->registerOps();
    }

    /** The shared ops panel at /ops: this app only names itself, its roles and its own links, and adds one tab. */
    private function registerOps(): void
    {
        $ops = $this->app->make(\WardenKobo\Ops\OpsRegistry::class);
        $ops->useProfile(new \WardenKobo\Ops\OpsProfile(
            appLabel: 'WaybillSafe',
            entityLabel: __('ops.entity'),
            entityPlural: __('ops.entity_plural'),
            partyLabels: array_combine($roles = array_keys((array) config('roles')), array_map(fn (string $r): string => \App\Support\RoleLabel::for($r), $roles)),
            accent: 'brand',
            resolveUrl: fn (string $ref): string => route('deals.resolve', ['ref' => $ref], false),
            proofUrl: fn (int $proofId): string => \Illuminate\Support\Facades\URL::signedRoute('proofs.photo', ['proof' => $proofId]),
            homeUrl: '/deals',
        ));
        $ops->register(new \App\Ops\CarrierTabModule());
    }

    /**
     * The judge console's roles (design 12): each role's label comes from config/roles.php, and its screen depends on the
     * deal's state. The screens are the same components the role pages use.
     *
     * @return list<array{key: string, label: string, screens: array<string, array{0: string, 1: ?string}>, default: array{0: string, 1: ?string}}>
     */
    private function consoleRoles(): array
    {
        $label = fn (string $role): string => \App\Support\RoleLabel::for($role);
        $tracking = [\App\Livewire\DealTracking::class, 'ref'];

        return [
            ['key' => 'seller', 'label' => $label('seller'), 'default' => $tracking, 'screens' => [
                'drafted' => [\App\Livewire\CreateDeal::class, null],
                'funded' => [\App\Livewire\DispatchProof::class, 'ref'],
                'return_at_origin' => [\App\Livewire\SellerCollection::class, 'ref'],
            ]],
            ['key' => 'buyer', 'label' => $label('buyer'), 'default' => $tracking, 'screens' => [
                'drafted' => [\App\Livewire\DealApproval::class, 'token'],
                'arrived' => [\App\Livewire\ParcelArrived::class, 'ref'],
            ]],
            ['key' => 'carrier', 'label' => $label('carrier'), 'default' => [\App\Livewire\ArrivalPanel::class, 'ref'], 'screens' => [
                'arrived' => [\App\Livewire\CodeEntryPanel::class, 'ref'],
            ]],
            ['key' => 'origin', 'label' => $label('origin'), 'default' => [\App\Livewire\OriginReturn::class, 'ref'], 'screens' => []],
            ['key' => 'resolver', 'label' => $label('resolver'), 'default' => [\App\Livewire\ResolverPanel::class, 'ref'], 'screens' => []],
        ];
    }
}

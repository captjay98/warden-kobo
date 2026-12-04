<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\BankIdentityInterface;
use App\Contracts\ListingFeedInterface;
use App\Contracts\MeterVerifierInterface;
use App\Contracts\QuoteParserInterface;
use App\Contracts\VirtualAccountInterface;
use App\Deals\BreakItDemo;
use App\Deals\HostileDemo;
use App\Mcp\MaiGidaServer;
use App\Ops\ListingsKycRefundsModule;
use App\Services\Ai\BillExtractorInterface;
use App\Services\Ai\DeedExplainerInterface;
use App\Services\Ai\DisputeSummarizerInterface;
use App\Services\Ai\LlmQuoteParser;
use App\Services\Ai\MetadataBillExtractor;
use App\Services\Ai\TemplateDeedExplainer;
use App\Services\Ai\TimelineDisputeSummarizer;
use App\Services\Lettings\LandlordApprovalCondition;
use App\Services\Lettings\PropertyDoubleLettingCondition;
use App\Services\Lettings\StateRulePackCondition;
use App\Services\Listings\SeededExternalFeedAdapter;
use App\Services\Payments\PaystackVirtualAccount;
use App\Services\Payments\SandboxVirtualAccount;
use App\Services\Quotes\RegexQuoteParser;
use App\Services\Verification\PaystackBankIdentity;
use App\Services\Verification\SandboxBankIdentity;
use App\Services\Verification\SandboxMeterVerifier;
use App\Services\Verification\VtpassMeterVerifier;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use WardenKobo\Accounts\MemberPayoutAccountResolver;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Demo\Hostile\HostileScript;
use WardenKobo\Ops\OpsProfile;
use WardenKobo\Ops\OpsRegistry;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Warden\Warden;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if ((string) config('warden-kobo.webhook_secret') === '') {
            config(['warden-kobo.webhook_secret' => hash_hmac('sha256', 'sandbox-webhook', (string) config('app.key'))]);
        }

        // Sandbox drivers are the defaults (MG-R9.3, design §5); the live HTTP adapters bind later lanes.
        $this->app->bind(ListingFeedInterface::class, SeededExternalFeedAdapter::class);

        // Quote parsing: the deterministic RegexQuoteParser is the default; the optional LLM
        // driver only binds when a deployment configures an endpoint (MG-R9.3a).
        $this->app->bind(QuoteParserInterface::class, fn ($app) => ((string) config('mai-gida.ai.quote_endpoint')) !== ''
            ? $app->make(LlmQuoteParser::class)
            : $app->make(RegexQuoteParser::class));

        // Verification drivers: deterministic Sandbox by default; Live HTTP only when a deployment opts in.
        $this->app->bind(MeterVerifierInterface::class, fn ($app) => config('mai-gida.verification.live')
            ? $app->make(VtpassMeterVerifier::class)
            : $app->make(SandboxMeterVerifier::class));

        $this->app->bind(BankIdentityInterface::class, fn ($app) => config('mai-gida.verification.live')
            ? $app->make(PaystackBankIdentity::class)
            : $app->make(SandboxBankIdentity::class));

        $this->app->bind(BillExtractorInterface::class, MetadataBillExtractor::class);

        // Invisible AI helpers (MG-R9.3c/d, design §9): the deterministic template drivers are the
        // default everywhere, so a deed explanation and a resolver summary never need a model call.
        $this->app->bind(DeedExplainerInterface::class, TemplateDeedExplainer::class);
        $this->app->bind(DisputeSummarizerInterface::class, TimelineDisputeSummarizer::class);

        // NIP checkout: the deterministic Sandbox DVA driver by default; the live Paystack
        // adapter only when a deployment opts in (MG-R6.1).
        $this->app->bind(VirtualAccountInterface::class, fn ($app) => config('mai-gida.payments.live')
            ? $app->make(PaystackVirtualAccount::class)
            : $app->make(SandboxVirtualAccount::class));

        // Live payout fingerprints for the Warden's commit-time account-swap re-check. A plain
        // constructor (not a container build): MemberPayoutAccountResolver's optional fallback
        // parameter is PayoutAccountResolver itself, which the container would resolve recursively.
        $this->app->singleton(\App\Services\Listings\ListingPhotos::class);
        $this->app->bindIf(PayoutAccountResolver::class, fn () => new MemberPayoutAccountResolver);
    }

    public function boot(): void
    {
        // Rate limits for the open endpoints: the WhatsApp webhook (it writes an append-only audit row per call), and every other API call.
        RateLimiter::for('dispute-thread', fn (Request $request) => Limit::perMinute((int) config('mai-gida.media.dispute_attachment.posts_per_minute'))->by('dispute-thread:'.$request->user()?->getAuthIdentifier()));
        RateLimiter::for('whatsapp', fn (Request $request) => Limit::perMinute(30)->by('whatsapp:'.$request->ip()));
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->getAuthIdentifier() ? 'user:'.$request->user()->getAuthIdentifier() : 'ip:'.$request->ip()));

        config([
            'warden-kobo.accounts.home' => '/app/',
            'warden-kobo.accounts.layout' => 'layouts.account',
            'warden-kobo.judge.layout' => 'layouts.account',
            'warden-kobo.judge.home' => '/console',
            'warden-kobo.console.layout' => 'layouts.console',
            'warden-kobo.console.roles' => $this->consoleRoles(),
            'warden-kobo.demo.naive_mcp' => true,
            'warden-kobo.connect' => [
                'path' => '/mcp/mai-gida', 'ability' => MaiGidaServer::ABILITY, 'server' => 'mai-gida',
                'note' => 'Sandbox only: no real money moves.',
                'member_note' => 'Your AI can check a rent quote, read the state rules and draft an open deed for your own listing. It cannot approve, pay, enter a code or touch a payout account. The tenant approves in this app. No real money moves in this sandbox.',
            ],
        ]);
        MaiGidaServer::registerAs('mai-gida', MaiGidaServer::REVIEWED_TOOLS);
        $this->app->bind(BreakItAdapter::class, BreakItDemo::class);
        $this->app->bind(\WardenKobo\Workspace\SampleDealSeeder::class, \App\Deals\JudgeSampleSeeder::class);
        $this->app->bind(HostileScript::class, HostileDemo::class);

        // Every Warden built in this app runs MaiGida's commit-time guards (R5.4).
        $this->app->singleton(PropertyDoubleLettingCondition::class);
        $this->app->singleton(LandlordApprovalCondition::class);
        $this->app->singleton(StateRulePackCondition::class);
        $this->app->tag([
            PropertyDoubleLettingCondition::class,
            LandlordApprovalCondition::class,
            StateRulePackCondition::class,
        ], Warden::LIVE_CONDITIONS_TAG);

        $this->registerOps();
    }

    /**
     * The shared ops panel at /ops: this app only names itself and its roles and adds one tab. Its member screens are the
     * Flutter app, so the resolve link is the app root and there is no signed proof route to preview from.
     */
    private function registerOps(): void
    {
        $ops = $this->app->make(OpsRegistry::class);
        $ops->useProfile(new OpsProfile(
            appLabel: 'MaiGida',
            entityLabel: __('ops.entity'),
            entityPlural: __('ops.entity_plural'),
            partyLabels: array_combine($roles = array_keys((array) config('roles')), array_map(fn (string $r): string => (string) config('roles.'.$r.'.label'), $roles)),
            accent: 'brand',
            resolveUrl: fn (string $ref): string => '/app/',
            homeUrl: '/app/',
        ));
        $ops->register(new ListingsKycRefundsModule());
    }

    /**
     * The Judge Console's role tabs (MG-R12.1): MaiGida's own labels from config/roles.php. MaiGida's
     * member screens live in the Flutter app (/app/), so a role pane stays empty and the console says
     * so — the deal state, the Warden inspector, the ledger tape and the drawer bar carry the show.
     *
     * @return list<array{key: string, label: string, screens: array<string, array{0: ?string, 1: ?string}>, default: array{0: null, 1: null}}>
     */
    private function consoleRoles(): array
    {
        $label = fn (string $role): string => (string) config('roles.'.$role.'.label');
        // MaiGida's role screens are the Flutter app; each tab shows the hold and links to /app/ (MG-R12.1).
        $pane = fn (string $role): array => ['key' => $role, 'label' => $label($role), 'default' => [\App\Livewire\RoleInApp::class, 'ref'], 'screens' => []];

        return [$pane('seller'), $pane('buyer'), $pane('carrier'), $pane('resolver')];
    }
}

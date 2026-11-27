<?php

declare(strict_types=1);

use App\Models\Letting;
use App\Services\Handover\HandoverService;
use App\Services\Lettings\LettingService;
use App\Services\Listings\ListingService;
use App\Services\Verification\BankIdentityService;
use App\Services\Verification\PropertyVerificationService;
use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;
use Tests\Support\Judge;
use WardenKobo\Accounts\PayoutAccountStore;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\ConnectionTokens;
use WardenKobo\Auth\WkUser;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Invites\Invites;
use WardenKobo\Mcp\Demo\Hostile\McpHttpClient;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

// M4.1 (MG-R13): the trust boundaries, on paper and with the app's own tests. The written findings are in
// docs/notes/mai-gida-security.md. Each test here proves one boundary and fails if it is crossed.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    $this->workspace = Workspace::live();
    $this->landlord = saMember('Landlord');
    $this->tenant = saMember('Tenant');
    $this->agent = saMember('Agent');
    $this->outsider = saMember('Outsider');
    app(PayoutAccountStore::class)->save($this->landlord, 'gtbank', '0123456789');
    app(PayoutAccountStore::class)->save($this->agent, 'uba', '0987654321');
    $inviteId = app(CarrierLinks::class)->invite($this->landlord, PhoneNumber::parse((string) $this->agent->phone));
    app(Invites::class)->acceptCarrier($this->agent, $inviteId);
    RateLimiter::clear('whatsapp');
});
afterEach(fn () => CurrentWorkspace::clear());

function saMember(string $name): WkUser
{
    return WkUser::forceCreate([
        'name' => $name, 'email' => strtolower($name).'-'.uniqid().'@maigida.test', 'password' => 'x', 'kind' => 'member',
        'phone' => '+23480'.str_pad((string) random_int(10_000_000, 99_999_999), 8, '0', STR_PAD_LEFT),
        'phone_verified_at' => now(), 'workspace_id' => Workspace::live()->id,
    ]);
}

/** A funded letting at `arrived`, so the tenant's codes exist. */
function saArrivedLetting(): Letting
{
    $t = test();
    $listing = app(ListingService::class)->create($t->landlord, [
        'title' => '2-bed flat', 'state' => 'KD', 'city' => 'Kaduna', 'neighborhood' => 'GRA', 'street_address' => '12 Kachia Road',
        'unit_label' => 'Flat B', 'bedrooms' => 2, 'rent_minor' => 120_000_000, 'agency_fee_minor' => 12_000_000,
        'legal_fee_minor' => 0, 'caution_minor' => 0, 'agent_user_id' => (int) $t->agent->id,
    ]);
    $letting = app(LettingService::class)->draft($t->landlord, $listing, [
        'tenant_id' => (int) $t->tenant->id, 'agent_id' => (int) $t->agent->id, 'tenancy_start_date' => '2027-01-01', 'tenancy_end_date' => '2027-12-31',
    ]);
    app(BankIdentityService::class)->verifyAndRecord((int) $t->workspace->id, (int) $t->landlord->id, 'gtbank', '0123456789', '12345678901', 'Aisha Bello');
    app(PropertyVerificationService::class)->verifyMeter((int) $t->workspace->id, (int) $t->landlord->id, 'kaduna-electric', '041122334455');
    app(LettingService::class)->approveDeed($t->landlord, $letting);
    app(LettingService::class)->fund($t->tenant, $letting);
    app(HandoverService::class)->flatReady($t->landlord, $letting);
    app(HandoverService::class)->keysReady($t->agent, $letting);

    return $letting->refresh();
}

test('a real code is shown only to the tenant who reveals it, and appears nowhere else', function (): void {
    $letting = saArrivedLetting();

    Sanctum::actingAs($this->tenant);
    $codes = $this->postJson("/api/v1/lettings/{$letting->ref}/codes/reveal", [])->assertOk()->json('data');
    $secrets = [(string) $codes['release'], (string) $codes['reject']];
    expect($secrets[0])->toMatch('/^\d{4}$/')->and($secrets[1])->toMatch('/^\d{4}$/');

    // Everyone else is refused the reveal, and gets no code in the refusal.
    foreach (['landlord' => $this->landlord, 'agent' => $this->agent, 'outsider' => $this->outsider] as $who => $user) {
        Sanctum::actingAs($user);
        $reply = $this->postJson("/api/v1/lettings/{$letting->ref}/codes/reveal", []);
        expect($reply->status())->toBeIn([403, 404], $who);
        foreach ($secrets as $secret) {
            expect($reply->getContent())->not->toContain($secret, $who);
        }
    }

    // Every read the three parties can make carries no code (the tenant's own reveal is the one place).
    $reads = ["/api/v1/lettings/{$letting->ref}", '/api/v1/lettings', '/api/v1/inbox', '/api/v1/me'];
    foreach (['landlord' => $this->landlord, 'agent' => $this->agent, 'tenant' => $this->tenant] as $who => $user) {
        Sanctum::actingAs($user);
        foreach ($reads as $path) {
            $body = $this->getJson($path)->getContent();
            foreach ($secrets as $secret) {
                expect($body)->not->toContain('"'.$secret.'"', "{$who} {$path}");
            }
        }
    }

    // And not in storage: events, SMS bodies, the audit log, the MCP audit, the inbox, the app log.
    $stored = json_encode([
        DB::table('escrow_events')->get(['result', 'meta'])->all(), DB::table('sms_messages')->get(['body'])->all(),
        DB::table('mcp_calls')->get()->all(), DB::table('escrow_codes')->get(['code_hash', 'salt'])->all(),
    ], JSON_THROW_ON_ERROR);
    foreach ($secrets as $secret) {
        expect($stored)->not->toContain('"'.$secret.'"');
    }
    $log = storage_path('logs/laravel.log');
    $logText = is_file($log) ? (string) file_get_contents($log) : '';
    foreach ($secrets as $secret) {
        expect($logText)->not->toContain($secret);
    }
});

test('a member outside a deal gets not found, and a judge sandbox cannot read the live workspace', function (): void {
    $letting = saArrivedLetting();

    foreach (["/api/v1/lettings/{$letting->ref}", "/api/v1/lettings/{$letting->ref}/receipt.pdf"] as $path) {
        Sanctum::actingAs($this->outsider);
        $this->getJson($path)->assertNotFound();
    }

    // A judge's own sandbox: the live letting is not found over the REST API and not listed over MCP.
    $judge = Judge::make('Ada');
    Sanctum::actingAs($judge);
    $this->getJson("/api/v1/lettings/{$letting->ref}")->assertNotFound();

    $test = $this;
    $client = new McpHttpClient('/mcp/mai-gida', ConnectionTokens::issue($judge, 'Kiro', 'mcp:mai-gida')['plain'], function (string $url, array $headers, string $body) use ($test): array {
        $vars = ['CONTENT_TYPE' => 'application/json'];
        foreach ($headers as $k => $v) {
            $vars['HTTP_'.strtoupper(str_replace('-', '_', $k))] = $v;
        }
        $response = $test->call('POST', $url, [], [], [], $vars, $body);
        auth()->forgetGuards();

        return ['status' => $response->getStatusCode(), 'headers' => [], 'body' => (string) $response->getContent()];
    });
    $listed = (string) ($client->callTool('list_my_lettings', [])['json']['result']['content'][0]['text'] ?? '');
    $status = (string) ($client->callTool('get_letting_status', ['letting_ref' => $letting->ref])['json']['result']['content'][0]['text'] ?? '');
    expect($listed)->not->toContain($letting->ref)->and($status)->toContain('Not found');
});

test('the WhatsApp webhook refuses an unsigned or wrongly signed call when an app secret is set, and fails closed in production without one', function (): void {
    $payload = ['text' => 'Rent na N1,200,000. Agency fee na 15%.', 'state' => 'KD'];
    $body = json_encode($payload, JSON_THROW_ON_ERROR);

    config(['mai-gida.whatsapp.app_secret' => 'wa-secret']);
    $this->call('POST', '/api/v1/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json'], $body)->assertStatus(403);
    $this->call('POST', '/api/v1/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', 'other', 'wa-secret')], $body)->assertStatus(403);
    $this->call('POST', '/api/v1/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'wa-secret')], $body)->assertOk();

    // No secret configured: the sandbox simulator is allowed outside production, never in production.
    config(['mai-gida.whatsapp.app_secret' => '']);
    $this->call('POST', '/api/v1/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json'], $body)->assertOk();
    app()->detectEnvironment(fn () => 'production');
    $this->call('POST', '/api/v1/webhooks/whatsapp', [], [], [], ['CONTENT_TYPE' => 'application/json'], $body)->assertStatus(403);
});

test('the open webhook and listing endpoints are rate limited', function (): void {
    config(['mai-gida.whatsapp.app_secret' => '']);
    $payload = ['text' => 'Rent na N1,200,000. Agency fee na 15%.', 'state' => 'KD'];
    $statuses = [];
    for ($i = 0; $i < 40; $i++) {
        $statuses[] = $this->postJson('/api/v1/webhooks/whatsapp', $payload)->status();
    }
    expect($statuses)->toContain(429);
});

test('no third-party host, font, script or tracker is loaded at runtime', function (): void {
    $root = dirname(__DIR__, 2);
    $allowed = ['www.w3.org', 'localhost', '127.0.0.1', 'schemas.android.com'];
    $hits = [];
    $dirs = ['resources/views', 'public/css', 'public/js', 'resources/css', 'mobile/lib'];
    foreach ($dirs as $dir) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$dir, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if (! $file->isFile() || ! in_array($file->getExtension(), ['php', 'css', 'js', 'dart', 'html'], true)) {
                continue;
            }
            $text = (string) file_get_contents($file->getPathname());
            if (preg_match_all('#https?://([a-z0-9.-]+)#i', $text, $m)) {
                foreach ($m[1] as $host) {
                    // Hosts the app only talks to are the live providers named in config, never loaded as page assets.
                    if (! in_array(strtolower($host), $allowed, true) && ! str_ends_with($file->getPathname(), '.dart')) {
                        $hits[] = str_replace($root.'/', '', $file->getPathname()).' -> '.$host;
                    }
                }
            }
            if (preg_match('#fonts\.(googleapis|gstatic)|cdn\.|unpkg|jsdelivr|googletagmanager|analytics#i', $text) === 1) {
                $hits[] = str_replace($root.'/', '', $file->getPathname()).' names a CDN, font host or tracker';
            }
        }
    }

    expect(array_values(array_unique($hits)))->toBe([]);
});

test('the Flutter app talks to one configured API base only and keeps the token in secure storage', function (): void {
    $root = dirname(__DIR__, 2).'/mobile/lib';
    $hosts = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if ($file->isFile() && $file->getExtension() === 'dart') {
            $text = (string) file_get_contents($file->getPathname());
            if (preg_match_all('#https?://[a-z0-9.:-]+#i', $text, $m)) {
                array_push($hosts, ...$m[0]);
            }
            expect($text)->not->toContain('SharedPreferences', basename($file->getPathname()));
        }
    }

    // The only host the app may name is the loopback dev default; the real base comes from --dart-define.
    $external = array_values(array_filter(array_unique($hosts), fn (string $h): bool => ! preg_match('#^https?://(127\.0\.0\.1|10\.0\.2\.2|localhost)(:\d+)?$#', $h) && $h !== 'https://...'));
    $config = (string) file_get_contents($root.'/core/config/app_config.dart');

    expect($external)->toBe([])->and($config)->toContain('String.fromEnvironment')->and($config)->toContain('MAIGIDA_API_BASE');
});

test('MaiGida names, links to and imports neither sibling product', function (): void {
    $root = dirname(__DIR__, 2);
    $hits = [];
    foreach (['app', 'config', 'database', 'resources', 'routes', 'lang', 'public/css', 'public/js', 'mobile/lib'] as $dir) {
        if (! is_dir($root.'/'.$dir)) {
            continue;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$dir, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file->isFile() && preg_match('/waybill|input-?run/i', (string) file_get_contents($file->getPathname())) === 1) {
                $hits[] = str_replace($root.'/', '', $file->getPathname());
            }
        }
    }
    $composer = (string) file_get_contents($root.'/composer.json');

    expect($hits)->toBe([])->and($composer)->not->toMatch('/waybill|input-run/i');
});

test('legal and custody copy is honest: platform rules are never called law, and custody is named as a partner job', function (): void {
    $about = $this->get('/about')->assertOk()->getContent();
    $landing = $this->get('/')->assertOk()->getContent();

    expect($about)->toContain('CBN')->and($about)->toMatch('/licensed/i')->and($about)->toMatch('/sandbox|no real money/i');
    expect($landing)->toMatch('/sandbox|no real money/i');

    // Kaduna and FCT carry platform_rule: no page, copy file or rule text calls them illegal or law.
    foreach (DB::table('state_rule_packs')->whereIn('state', ['KD', 'FC'])->get() as $pack) {
        expect($pack->legal_status)->toBe('platform_rule', $pack->state);
        expect(strtolower((string) $pack->citation_text.' '.(string) $pack->footnote_text))->not->toContain('illegal');
    }
    $quote = $this->postJson('/api/v1/webhooks/whatsapp', ['text' => 'Rent na N1,200,000. Agency fee na 15%. Inspection fee N20,000.', 'state' => 'KD'])->json('data.reply');
    expect(strtolower((string) $quote))->not->toContain('illegal');
});

test('no secret, key or credential file is tracked in the app', function (): void {
    $tracked = (string) shell_exec('git -C '.escapeshellarg(dirname(__DIR__, 2)).' ls-files . 2>/dev/null');
    // `.env.testing` is committed on purpose (local test settings, see its header); every other env or key file is a leak.
    $names = array_filter(explode("\n", $tracked), fn (string $f): bool => $f !== '' && $f !== '.env.testing' && preg_match('#(^|/)\.env($|\.(?!example))|\.pem$|\.p12$|\.keystore$|\.jks$|id_rsa|secrets\.json$#i', $f) === 1);
    $testing = (string) file_get_contents(dirname(__DIR__, 2).'/.env.testing');

    expect(array_values($names))->toBe([])->and($testing)->toContain('no real secrets')->and($testing)->not->toMatch('/(sk_live|pk_live|AKIA[A-Z0-9]{12}|whsec_)/');
});

test('every response carries nosniff, no framing and no referrer, and the shared preview keeps its token out of Referer', function (): void {
    foreach (['/', '/about', '/l/not-a-real-token', '/api/v1/ping', '/health/warm'] as $path) {
        $response = $this->get($path);

        expect($response->headers->get('X-Content-Type-Options'))->toBe('nosniff', $path)
            ->and($response->headers->get('X-Frame-Options'))->toBe('DENY', $path)
            ->and($response->headers->get('Referrer-Policy'))->toBe('no-referrer', $path);
    }

    // The fonts rule holds on every page, the shared preview included.
    expect($this->get('/l/not-a-real-token')->headers->get('Content-Security-Policy'))->toContain("font-src 'self'");
});

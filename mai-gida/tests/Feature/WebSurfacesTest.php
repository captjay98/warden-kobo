<?php

declare(strict_types=1);

use App\Services\Lettings\LettingService;
use App\Services\Listings\ListingService;
use App\Services\Preview\GuestPreviewService;
use App\Services\Quotes\QuoteCheckService;
use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Judge;
use WardenKobo\Accounts\PayoutAccountStore;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Invites\Invites;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Mcp\Gateway\DraftGateway;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

// M3.1 (MG-R12, MG-R13, design §11): the four web surfaces. The landing is one static page for
// everyone (EDGE-R1): no session, no cookie, no database work, cached at the edge with the live
// heist counter and the app's screens. /about carries the verified law citations and the CBN
// custody honesty. /l/{token} is the guest preview a WhatsApp invite opens. /console is the
// judge's console with the 9-move Heist and Connect Your Own AI.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
});
afterEach(fn () => CurrentWorkspace::clear());

test('the landing is the same bytes for everyone, with no session, no cookie and zero DB queries', function (): void {
    DB::enableQueryLog();
    $first = $this->get('/')->assertOk()
        ->assertHeader('Cache-Control', 'public, s-maxage=300, stale-while-revalidate=86400');

    expect($first->headers->get('Set-Cookie'))->toBeNull()
        ->and(DB::getQueryLog())->toBe([]);

    $second = $this->get('/');
    expect($second->getContent())->toBe($first->getContent());
});

test('the landing shows the live heist counter, the app surfaces and the nine moves, and names no other product', function (): void {
    $html = $this->get('/')->assertOk()->getContent();

    // The live counter: a same-origin fetch of /wk/heist-total after load, with a static fallback of the same height.
    expect($html)->toContain('data-heist-total')
        ->and($html)->toContain('/js/heist-total.js')
        ->and($html)->toContain('stolen');

    // The approved mock draws the app's surfaces in the Tubali look (deed, role workbench with the
    // handover keypad, draft fee check) rather than holding screenshots; each is a named surface.
    expect($html)->toContain('data-screen="deed"')
        ->and($html)->toContain('data-screen="workbench"')
        ->and($html)->toContain('data-screen="quote"')
        ->and($html)->toContain('data-role="keypad"');

    // The nine Heist moves by their button names, and the way into the console.
    foreach (['Duplicate webhook', 'Double release', 'Price changed', 'Account swapped', 'Hostile agent', 'Guess the code', 'Time travel', 'Edit the approved text', 'Add a fee at the door'] as $move) {
        expect($html)->toContain($move);
    }
    expect($html)->toContain('href="'.url('/console').'"');

    // MG-R13.1 and the plain-copy rule: the other products are never named, no kobo on a public page.
    expect($html)->not->toContain('WaybillSafe')
        ->and($html)->not->toContain('InputRun')
        ->and(strtolower($html))->not->toContain('kobo')
        ->and($html)->not->toContain('sha256');
});

test('about tells the verified laws and the CBN custody honesty', function (): void {
    $html = $this->get('/about')->assertOk()->getContent();

    expect($html)
        // The three verified citations, exactly as the State Rule Packs carry them.
        ->toContain('Landlord and Tenant Law No. 17, 2018')
        ->toContain('HB. 2839')
        ->toContain('LASRERA')
        // The Lagos prime-area exemptions under the 2011 Tenancy Law.
        ->toContain('Lagos State Tenancy Law 2011')
        ->toContain('Apapa')->toContain('Ikeja GRA')->toContain('Ikoyi')->toContain('Victoria Island')
        // CBN custody honesty: live custody through a licensed bank/trustee FBO partner, sandbox moves nothing.
        ->toContain('CBN-licensed')
        ->toContain('no real money')
        // Honesty about what is a platform rule and what is law.
        ->toContain('not law')
        // Plain user copy only.
        ->and(strtolower($html))->not->toContain('kobo')
        ->and($html)->not->toContain('WaybillSafe')
        ->and($html)->not->toContain('InputRun');
});

test('a guest opens the shareable preview from the WhatsApp link and can go on into the app', function (): void {
    $result = app(QuoteCheckService::class)->checkWhatsApp(
        '2-Bed Yaba, Lagos: Rent ₦2.5M, agency 15% (₦375k), legal 10% (₦250k), caution ₦200k, inspection ₦15k.',
        'LA',
    );

    expect($result['verdict'])->toBe('flagged')
        ->and($result['share_link'])->toStartWith('/l/');

    $token = substr((string) parse_url($result['share_link'], PHP_URL_PATH), strlen('/l/'));
    $response = $this->get('/l/'.$token)->assertOk();

    $html = $response->getContent();
    expect($html)->toContain('Lagos')
        ->toContain('₦')
        // The deep link into the app, where the guest signs up and locks the flat.
        ->toContain('/app/')
        // The guest gets the plain verdict, never the raw quote internals or a secret.
        ->and($html)->not->toContain('raw_text')
        ->and(strtolower($html))->not->toContain('kobo')
        // The preview needs no session of its own.
        ->and($response->headers->get('Set-Cookie'))->toBeNull();
});

test('an unknown token still lands a guest on the onboarding preview', function (): void {
    $this->get('/l/not-a-real-token')->assertOk()
        ->assertSee('MaiGida')
        ->assertSee('/app/');
});

test('the console needs a judge and shows the roles, the heist and Connect your own AI', function (): void {
    $this->get('/console')->assertRedirect(route('warden-kobo.judge.login'));

    $judge = Judge::make();
    $html = $this->actingAs($judge)->get('/console')->assertOk()->getContent();

    expect($html)
        // MaiGida's own role labels on the tabs.
        ->toContain('Landlord')->toContain('Tenant')->toContain('Letting Agent')->toContain('MaiGida Dispute Resolver')
        // The package console's landmark regions.
        ->toContain('Deal state')->toContain('Warden inspector')->toContain('Ledger tape')
        // The 9-move Heist and Connect Your Own AI on the drawer bar.
        ->toContain('Break It')->toContain('Connect your own AI');
});

test('the link a draft_letting call hands out opens a plain deed preview, with no codes and no payout details', function (): void {
    $this->seed(StateRulePackSeeder::class);
    $workspace = Workspace::live();
    $landlord = WkUser::forceCreate([
        'name' => 'Landlord', 'email' => 'l-'.uniqid().'@maigida.test', 'password' => 'x', 'kind' => 'member',
        'phone' => '+2348031112233', 'phone_verified_at' => now(), 'workspace_id' => $workspace->id,
    ]);
    app(PayoutAccountStore::class)->save($landlord, 'gtbank', '0123456789');
    // A deed with an agency fee needs the landlord's linked agent (LettingService::agentFor).
    $agent = WkUser::forceCreate([
        'name' => 'Agent', 'email' => 'a-'.uniqid().'@maigida.test', 'password' => 'x', 'kind' => 'member',
        'phone' => '+2348039998877', 'phone_verified_at' => now(), 'workspace_id' => $workspace->id,
    ]);
    app(PayoutAccountStore::class)->save($agent, 'uba', '0987654321');
    app(Invites::class)->acceptCarrier($agent, app(CarrierLinks::class)->invite($landlord, PhoneNumber::parse('+2348039998877')));
    $listing = app(ListingService::class)->create($landlord, [
        'title' => '2-bed flat, Barnawa GRA', 'state' => 'KD', 'city' => 'Kaduna', 'neighborhood' => 'Barnawa GRA',
        'street_address' => '12 Kachia Road', 'unit_label' => 'Flat B', 'bedrooms' => 2,
        'rent_minor' => 120_000_000, 'agency_fee_minor' => 12_000_000, 'legal_fee_minor' => 0, 'caution_minor' => 0,
    ]);
    $gateway = DraftGateway::forWorkspace((int) $workspace->id, Clocks::forWorkspace((int) $workspace->id), 'Kiro', null, 'user:'.$landlord->id);
    $draft = app(LettingService::class)->draftOpen($gateway, DraftOrigin::Mcp, $landlord, $listing, 120_000_000, 12_000_000, 0);

    $handle = GuestPreviewService::handle('draft', (int) $draft->id);
    $html = $this->get('/l/'.$handle)->assertOk()->getContent();

    expect($html)->toContain($draft->ref)->toContain('₦1,320,000')->toContain('Open deed')
        ->not->toContain('0123456789')->not->toContain($draft->token)->not->toContain('payout')->not->toContain('Release Code');
});

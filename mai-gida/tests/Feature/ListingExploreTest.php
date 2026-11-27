<?php

declare(strict_types=1);

use App\Contracts\ListingFeedInterface;
use App\Models\Listing;
use App\Models\StateRulePack;
use App\Services\Listings\ListingHoldService;
use App\Services\Listings\ListingService;
use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use WardenKobo\Auth\WkUser;
use WardenKobo\Money\Money;
use WardenKobo\Workspace\Workspace;

// MG-R3: two-tier Explore feed — direct listings (pending_verification/verified) plus the
// external listing bridge, with an honest all-in Year-1 total in integer kobo throughout.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    $this->workspace = Workspace::live();

    $this->landlord = WkUser::forceCreate([
        'name' => 'Landlord', 'email' => 'landlord-'.uniqid().'@maigida.test', 'password' => 'x',
        'kind' => 'member', 'phone' => '+2348010000001', 'phone_verified_at' => now(),
        'workspace_id' => $this->workspace->id,
    ]);

    Sanctum::actingAs($this->landlord);

    // KD 10% caps, Lagos 10% single-agent + no inspection fee, NG_DEFAULT fallback.
    expect(StateRulePack::query()->count())->toBe(38);
});

function listingPayload(array $overrides = []): array
{
    return array_merge([
        'title' => '2-bed flat, Barnawa GRA',
        'state' => 'KD',
        'city' => 'Kaduna',
        'neighborhood' => 'Barnawa GRA',
        'street_address' => '12 Kachia Road',
        'unit_label' => 'Flat B',
        'bedrooms' => 2,
        'rent_minor' => 120_000_000,      // ₦1,200,000
        'agency_fee_minor' => 12_000_000, // 10%
        'legal_fee_minor' => 12_000_000,  // 10%
        'caution_minor' => 5_000_000,     // ₦50,000
        'photos_json' => ['a.jpg', 'b.jpg'],
    ], $overrides);
}

test('20-sec direct listing saves as pending_verification', function (): void {
    $this->postJson('/api/v1/listings', listingPayload())
        ->assertCreated()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('data.verification_status', 'pending_verification')
        ->assertJsonPath('data.status', 'available');

    $row = DB::table('listings')->first();
    expect($row->verification_status)->toBe('pending_verification')
        ->and($row->status)->toBe('available')
        ->and($row->owner_user_id)->toBe($this->landlord->id)
        ->and($row->workspace_id)->toBe($this->workspace->id)
        ->and($row->source)->toBe('direct');
});

test('verified flats rank first and filter cleanly', function (): void {
    $service = app(ListingService::class);

    $service->create($this->landlord, listingPayload([
        'title' => 'Pending flat, Barnawa',
        'rent_minor' => 200_000_000, 'agency_fee_minor' => 20_000_000,
        'legal_fee_minor' => 20_000_000, 'caution_minor' => 0,
    ]));

    $service->create($this->landlord, listingPayload([
        'title' => 'Verified flat, Barnawa',
        'rent_minor' => 105_000_000, 'agency_fee_minor' => 10_500_000,
        'legal_fee_minor' => 10_500_000, 'caution_minor' => 0,
    ]));
    DB::table('listings')->where('title', 'Verified flat, Barnawa')->update([
        'verification_status' => 'verified',
        'property_fingerprint' => 'sha256-verified',
    ]);

    // Out-of-scope rows a clean filter must never return.
    $service->create($this->landlord, listingPayload([
        'title' => 'Lagos flat, Yaba', 'state' => 'LA', 'city' => 'Lagos', 'neighborhood' => 'Yaba',
        'bedrooms' => 3, 'rent_minor' => 900_000_000, 'agency_fee_minor' => 90_000_000,
        'legal_fee_minor' => 90_000_000, 'caution_minor' => 0,
    ]));
    $service->create($this->landlord, listingPayload([
        'title' => 'Held flat, Kaduna', 'city' => 'Kaduna',
    ]));
    DB::table('listings')->where('title', 'Held flat, Kaduna')->update(['status' => 'held']);
    $service->create($this->landlord, listingPayload([
        'title' => 'Cheap 1-bed, Kaduna', 'city' => 'Kaduna', 'bedrooms' => 1,
        'rent_minor' => 60_000_000, 'agency_fee_minor' => 6_000_000,
        'legal_fee_minor' => 6_000_000, 'caution_minor' => 0,
    ]));

    // Verified first, held and out-of-filter rows absent.
    $all = $this->getJson('/api/v1/listings?state=KD&city=Kaduna')
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->json('data.listings');
    $titles = array_column($all, 'title');
    expect($titles)->toBe(['Verified flat, Barnawa', 'Cheap 1-bed, Kaduna', 'Pending flat, Barnawa', '3-bedroom flat, Barnawa GRA']);

    $verifiedOnly = $this->getJson('/api/v1/listings?state=KD&city=Kaduna&verified_only=1')
        ->assertOk()->json('data.listings');
    expect(array_column($verifiedOnly, 'title'))->toBe(['Verified flat, Barnawa'])
        ->and(array_column($verifiedOnly, 'verification_status'))->toBe(['verified']);

    $byBudget = $this->getJson('/api/v1/listings?state=KD&city=Kaduna&max_total_year_one_minor=130000000')
        ->assertOk()->json('data.listings');
    expect(array_column($byBudget, 'title'))->toBe(['Verified flat, Barnawa', 'Cheap 1-bed, Kaduna']);

    $byBedrooms = $this->getJson('/api/v1/listings?state=KD&city=Kaduna&bedrooms=1')
        ->assertOk()->json('data.listings');
    expect(array_column($byBedrooms, 'title'))->toBe(['Cheap 1-bed, Kaduna']);
});

test('all-in Year-1 total matches integer kobo sum', function (): void {
    $res = $this->postJson('/api/v1/listings', listingPayload())
        ->assertCreated();

    $expected = Money::kobo(120_000_000)
        ->add(Money::kobo(12_000_000))
        ->add(Money::kobo(12_000_000))
        ->add(Money::kobo(5_000_000));

    $row = DB::table('listings')->first();
    expect($row->total_year_one_minor)->toBe($expected->minor())
        ->and($row->total_year_one_minor)->toBe(149_000_000)
        ->and($res->json('data.total_year_one_display'))->toBe('₦1,490,000');

    // The sum is recomputed server-side: a client-supplied total cannot diverge from the parts.
    $res2 = $this->postJson('/api/v1/listings', listingPayload([
        'title' => 'Forged total flat', 'total_year_one_minor' => 1,
    ]))->assertCreated();
    expect(DB::table('listings')->orderBy('id')->skip(1)->first()->total_year_one_minor)
        ->toBe($expected->minor());
});

test('external listings carry external_unverified badge', function (): void {
    $feed = app(ListingFeedInterface::class);
    app(ListingService::class)->syncExternalFeed($feed->fetch());

    $external = Listing::query()->where('source', 'external_feed')->get();
    expect($external->count())->toBeGreaterThan(0);

    foreach ($external as $listing) {
        expect($listing->verification_status->value)->toBe('external_unverified')
            ->and($listing->source_name)->not->toBeNull()
            ->and($listing->source_url)->not->toBeNull();
    }

    // Sync is idempotent and Explore surfaces the badge.
    app(ListingService::class)->syncExternalFeed($feed->fetch());
    expect(Listing::query()->where('source', 'external_feed')->count())->toBe($external->count());

    $feedRows = $this->getJson('/api/v1/listings?city='.urlencode('Kaduna'))->assertOk()->json('data.listings');
    $badged = array_values(array_filter($feedRows, fn (array $r): bool => $r['verification_status'] === 'external_unverified'));
    expect($badged)->not->toBe([])
        ->and($badged[0]['source_name'])->not->toBeNull();
});

test('pasted Jiji/WhatsApp listing runs quote check and generates invite', function (): void {
    $paste = '2 bedroom flat for rent at Barnawa GRA, Kaduna. Asking N1,200,000 per year. '
        .'Agency fee 15%. Legal 10%. Inspection fee N20,000. Call the agent.';

    $res = $this->postJson('/api/v1/listings/import', ['raw_text' => $paste, 'state' => 'KD'])
        ->assertOk()
        ->assertJsonPath('ok', true);

    $card = $res->json('data.card');
    expect($card['city'])->toBe('Kaduna')
        ->and($card['bedrooms'])->toBe(2)
        ->and($card['verdict'])->toBe('flagged')
        ->and($res->json('data.quote_check.violations'))->not->toBeEmpty()
        ->and($res->json('data.quote_check.blocked_fees_minor'))->toBeGreaterThan(0);

    // The paste audited against the KD pack: 15% agency breaches the 10% cap, inspection fee refused.
    $check = DB::table('quote_checks')->first();
    expect($check->channel)->toBe('app')
        ->and($check->state)->toBe('KD')
        ->and($check->verdict)->toBe('flagged')
        ->and($check->blocked_fees_minor)->toBeGreaterThan(0);

    $message = (string) $res->json('data.invite.message');
    expect($message)->toContain('/l/')
        ->and($res->json('data.invite.token'))->not->toBeEmpty();
});

test('funded hold flips listing status to held', function (): void {
    $listing = app(ListingService::class)->create($this->landlord, listingPayload());
    expect($listing->refresh()->status->value)->toBe('available');

    // MG-R3.4: the hold transaction flips available -> held atomically (the letting flow in M1.4
    // calls this inside the funded-hold transaction).
    app(ListingHoldService::class)->markHeld((int) $listing->id);
    expect($listing->refresh()->status->value)->toBe('held');

    // A held listing leaves active Explore results.
    $titles = array_column(
        $this->getJson('/api/v1/listings?state=KD&city=Kaduna')->assertOk()->json('data.listings'),
        'title',
    );
    expect($titles)->not->toContain('2-bed flat, Barnawa GRA');

    // It is not flip-able twice.
    expect(fn () => app(ListingHoldService::class)->markHeld((int) $listing->id))
        ->toThrow(RuntimeException::class);

    // Cancel/refund reverts it to available and Explore shows it again.
    app(ListingHoldService::class)->markAvailable((int) $listing->id);
    expect($listing->refresh()->status->value)->toBe('available');
    $titles = array_column(
        $this->getJson('/api/v1/listings?state=KD&city=Kaduna')->assertOk()->json('data.listings'),
        'title',
    );
    expect($titles)->toContain('2-bed flat, Barnawa GRA');
});

test('external listings are unowned: no bridge user is created and no letting can be drafted on them', function (): void {
    app(ListingService::class)->syncExternalFeed(app(ListingFeedInterface::class)->fetch());

    $external = Listing::query()->where('source', 'external_feed')->get();
    expect($external->count())->toBeGreaterThan(0);
    foreach ($external as $listing) {
        expect($listing->owner_user_id)->toBeNull();
    }
    expect(DB::table('users')->where('name', 'External Listing Bridge')->exists())->toBeFalse();

    expect(fn () => app(\App\Services\Lettings\LettingService::class)->draft($this->landlord, $external->first(), ['tenant_id' => $this->landlord->id]))
        ->toThrow(\App\Services\Lettings\LettingRefusedException::class, 'listing_unowned');
});

<?php

declare(strict_types=1);

use App\Models\Letting;
use App\Models\Listing;
use App\Models\VirtualAccount;
use App\Services\Disputes\DisputeService;
use App\Services\Handover\HandoverService;
use App\Services\Lettings\LettingService;
use App\Services\Listings\ListingService;
use App\Services\Payments\SandboxVirtualAccount;
use App\Services\Verification\BankIdentityService;
use App\Services\Verification\PropertyVerificationService;
use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use WardenKobo\Accounts\PayoutAccountStore;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\WkUser;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Invites\Invites;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Parties\Grants;
use WardenKobo\Workspace\Workspace;

// Web workspace API fields: Today board, lettings filters and counts, detail extras, Explore filters,
// the live listing check and the inbox filter. Self-contained: helpers are prefixed `wa`.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    $this->workspace = Workspace::live();
    config(['mai-gida.payments.webhook_secret' => 'whsec_test_maigida']);

    $this->landlord = waMember('Landlord Sani');
    $this->tenant = waMember('Tenant Aisha');
    $this->agent = waMember('Agent Musa');
    $this->resolver = waMember('Resolver Ngozi');
    $this->stranger = waMember('Stranger Obi');
    app(PayoutAccountStore::class)->save($this->landlord, 'gtbank', '0123456789');
    app(PayoutAccountStore::class)->save($this->agent, 'uba', '0987654321');
    $inviteId = app(CarrierLinks::class)->invite($this->landlord, PhoneNumber::parse((string) $this->agent->phone));
    app(Invites::class)->acceptCarrier($this->agent, $inviteId);
    app(Grants::class)->grant($this->resolver, 'resolver');
});

function waMember(string $name): WkUser
{
    return WkUser::forceCreate([
        'name' => $name, 'email' => strtolower(str_replace(' ', '', $name)).'-'.uniqid().'@maigida.test', 'password' => 'x',
        'kind' => 'member', 'phone' => '+23480'.str_pad((string) random_int(10_000_000, 99_999_999), 8, '0', STR_PAD_LEFT),
        'phone_verified_at' => now(), 'workspace_id' => Workspace::live()->id,
    ]);
}

function waListing(array $over = []): Listing
{
    $t = test();

    return app(ListingService::class)->create($t->landlord, $over + [
        'title' => '2-bed flat, Barnawa GRA', 'state' => 'KD', 'city' => 'Kaduna', 'neighborhood' => 'Barnawa GRA',
        'street_address' => '12 Kachia Road', 'unit_label' => 'Flat '.random_int(100, 999), 'bedrooms' => 2, 'rent_minor' => 120_000_000,
        'agency_fee_minor' => 12_000_000, 'legal_fee_minor' => 12_000_000, 'caution_minor' => 5_000_000, 'agent_user_id' => (int) $t->agent->id,
    ]);
}

function waDraft(array $listing = [], ?WkUser $tenant = null, array $dates = ['2027-01-01', '2027-12-31']): Letting
{
    $t = test();

    return app(LettingService::class)->draft($t->landlord, waListing($listing), [
        'tenant_id' => (int) ($tenant ?? $t->tenant)->id, 'agent_id' => (int) $t->agent->id,
        'tenancy_start_date' => $dates[0], 'tenancy_end_date' => $dates[1],
    ]);
}

function waLock(Letting $letting): void
{
    $t = test();
    if (! DB::table('landlord_approvals')->where('letting_id', $letting->id)->exists()) {
        app(BankIdentityService::class)->verifyAndRecord((int) $t->workspace->id, (int) $t->landlord->id, 'gtbank', '0123456789', '12345678901', 'Aisha Bello');
        app(PropertyVerificationService::class)->verifyMeter((int) $t->workspace->id, (int) $t->landlord->id, 'kaduna-electric', '041122334455');
    }
    app(LettingService::class)->approveDeed($t->landlord, $letting);
}

function waFund(Letting $letting): void
{
    waLock($letting);
    app(LettingService::class)->fund(test()->tenant, $letting);
}

function waArrive(Letting $letting): void
{
    waFund($letting);
    app(HandoverService::class)->flatReady(test()->landlord, $letting);
    app(HandoverService::class)->keysReady(test()->agent, $letting);
}

/** @return array<string, mixed> */
function waToday(WkUser $who): array
{
    Sanctum::actingAs($who);

    return test()->getJson('/api/v1/today')->assertOk()->json('data');
}

function waKinds(array $today): array
{
    return array_column($today['items'], 'kind');
}

// 1 · Today -----------------------------------------------------------------------------------------------------------

test('today: the landlord is asked to lock a bank, nobody else is, and counts list every kind', function (): void {
    $letting = waDraft();

    $landlord = waToday($this->landlord);
    expect($landlord['items'])->toHaveCount(1)
        ->and($landlord['items'][0])->toMatchArray(['letting_ref' => $letting->ref, 'kind' => 'lock_bank', 'label' => 'Lock bank', 'due_at' => null])
        ->and($landlord['items'][0]['title'])->toBe('2-bed flat, Barnawa GRA')
        ->and(array_keys($landlord['counts']))->toEqualCanonicalizing(['lock_bank', 'pay_rest', 'extend_window', 'enter_code', 'mark_keys_ready', 'accept_invite', 'resolve_dispute', 'test_keys'])
        ->and($landlord['counts']['lock_bank'])->toBe(1)->and($landlord['counts']['pay_rest'])->toBe(0)->and($landlord['total'])->toBe(1);

    foreach ([$this->tenant, $this->agent, $this->resolver, $this->stranger] as $other) {
        expect(waToday($other)['items'])->toBe([]);
    }
});

test('today: the tenant pays the rest once the landlord has locked, with the amount still to send', function (): void {
    $letting = waDraft();
    waLock($letting);

    expect(waToday($this->landlord)['items'])->toBe([]);
    $tenant = waToday($this->tenant);
    expect($tenant['items'])->toHaveCount(1)
        ->and($tenant['items'][0]['kind'])->toBe('pay_rest')
        ->and($tenant['items'][0]['amount_display'])->toBe(NairaFormatter::format(Money::kobo((int) $letting->total_hold_minor)));

    // After the account is issued the card carries its closing time, and a part payment lowers the amount.
    Sanctum::actingAs($this->tenant);
    $this->postJson("/api/v1/lettings/{$letting->ref}/checkout", [])->assertOk();
    $va = VirtualAccount::query()->where('letting_id', $letting->id)->firstOrFail();
    $payload = app(SandboxVirtualAccount::class)->simulateTransfer($va, 40_000_000, 9001);
    $this->postJson('/api/v1/webhooks/nip', $payload, ['x-paystack-signature' => hash_hmac('sha512', (string) json_encode($payload, JSON_THROW_ON_ERROR), 'whsec_test_maigida')])->assertOk();

    $item = waToday($this->tenant)['items'][0];
    expect($item['due_at'])->not->toBeNull()
        ->and($item['amount_display'])->toBe(NairaFormatter::format(Money::kobo((int) $letting->total_hold_minor - 40_000_000)));
});

test('today: handover steps go to the landlord, then the agent, then the tenant and agent', function (): void {
    $letting = waDraft();
    waFund($letting);
    expect(waKinds(waToday($this->landlord)))->toBe(['mark_keys_ready'])
        ->and(waToday($this->tenant)['items'])->toBe([])->and(waToday($this->agent)['items'])->toBe([]);

    app(HandoverService::class)->flatReady($this->landlord, $letting);
    expect(waKinds(waToday($this->agent)))->toBe(['mark_keys_ready'])->and(waToday($this->landlord)['items'])->toBe([]);

    app(HandoverService::class)->keysReady($this->agent, $letting);
    expect(waKinds(waToday($this->tenant)))->toContain('test_keys')
        ->and(waKinds(waToday($this->agent)))->toBe(['enter_code'])
        ->and(waToday($this->landlord)['items'])->toBe([]);
    expect(json_encode(waToday($this->tenant)))->not->toContain('token')->not->toContain('hash');
});

test('today: a dispute goes to the resolver only, and a pending agent invite is an accept_invite card', function (): void {
    $letting = waDraft();
    waArrive($letting);
    app(DisputeService::class)->open($this->tenant, $letting, [['type' => 'photo', 'key' => 'k1']], ['keys_do_not_open']);

    expect(waKinds(waToday($this->resolver)))->toBe(['resolve_dispute'])
        ->and(waToday($this->resolver)['items'][0]['letting_ref'])->toBe($letting->ref)
        ->and(waToday($this->landlord)['items'])->toBe([])
        ->and(waKinds(waToday($this->tenant)))->not->toContain('resolve_dispute');

    $newcomer = waMember('Agent Newcomer');
    Sanctum::actingAs($this->landlord);
    $this->postJson('/api/v1/agents/invite', ['phone' => $newcomer->phone, 'kind' => 'agent'])->assertCreated();
    $card = waToday($newcomer)['items'][0];
    expect($card['kind'])->toBe('accept_invite')->and($card['letting_ref'])->toBeNull()->and($card['title'])->toContain('Landlord Sani');
});

test('today: closest deadline first, cards without a deadline after, and unknown query fields are refused by name', function (): void {
    $locked = waDraft();
    waLock($locked);
    Sanctum::actingAs($this->tenant);
    $this->postJson("/api/v1/lettings/{$locked->ref}/checkout", [])->assertOk();
    $draftOnly = waDraft(['street_address' => '3 Other Road']);
    $second = waMember('Tenant Two');
    $both = waDraft(['street_address' => '4 Third Road'], $this->tenant);
    waLock($both);
    $tenantItems = waToday($this->tenant)['items'];
    expect($tenantItems[0]['letting_ref'])->toBe($locked->ref)->and($tenantItems[0]['due_at'])->not->toBeNull()
        ->and(end($tenantItems)['due_at'])->toBeNull();

    $this->getJson('/api/v1/today?colour=red')->assertStatus(422)->assertJsonPath('error.fields.colour.0', fn ($v) => str_contains((string) $v, 'colour'));
    expect($draftOnly->id)->not->toBe($second->id);
});

// 2 · Lettings list ----------------------------------------------------------------------------------------------------

test('lettings list: default response keeps its shape and gains estate, my_role and counts', function (): void {
    $a = waDraft();
    waLock($a);
    $b = waDraft(['neighborhood' => 'Ungwan Rimi', 'street_address' => '9 Rimi Road'], null, ['2028-01-01', '2028-12-31']);
    waFund($b);

    Sanctum::actingAs($this->tenant);
    $res = $this->getJson('/api/v1/lettings')->assertOk();
    $rows = collect($res->json('data.lettings'));
    expect($rows)->toHaveCount(2)
        ->and($rows->pluck('estate')->sort()->values()->all())->toBe(['Barnawa GRA', 'Ungwan Rimi'])
        ->and($rows->pluck('my_role')->unique()->all())->toBe(['tenant'])
        ->and($res->json('data.counts'))->toMatchArray(['needs_me' => 1, 'held' => 1, 'disputed' => 0, 'done' => 0, 'all' => 2])
        ->and($rows->firstWhere('ref', $a->ref))->toHaveKeys(['ref', 'state', 'deal_state', 'is_open', 'rent_minor', 'next_action', 'transfer', 'window']);
    expect($res->json('data.page'))->toMatchArray(['page' => 1, 'per_page' => null, 'has_more' => false, 'total' => 2]);
});

test('lettings list: filters by status group, role, estate and search, scoped to the caller', function (): void {
    $a = waDraft();
    waLock($a);
    $b = waDraft(['neighborhood' => 'Ungwan Rimi', 'street_address' => '9 Rimi Road'], null, ['2028-01-01', '2028-12-31']);
    waFund($b);
    $c = waDraft(['street_address' => '5 Disputed Close'], null, ['2029-01-01', '2029-12-31']);
    waArrive($c);
    app(DisputeService::class)->open($this->tenant, $c, [], ['keys_do_not_open']);

    Sanctum::actingAs($this->tenant);
    $refs = fn (string $query): array => collect($this->getJson('/api/v1/lettings?'.$query)->assertOk()->json('data.lettings'))->pluck('ref')->sort()->values()->all();
    $sorted = fn (array $r): array => collect($r)->sort()->values()->all();
    expect($refs('status=needs_me'))->toBe($sorted([$a->ref]))
        ->and($refs('status=held'))->toBe($sorted([$b->ref]))
        ->and($refs('status=disputed'))->toBe($sorted([$c->ref]))
        ->and($refs('status=all'))->toBe($sorted([$a->ref, $b->ref, $c->ref]))
        ->and($refs('estate=Ungwan+Rimi'))->toBe([$b->ref])
        ->and($refs('q=rimi'))->toBe([$b->ref])
        ->and($refs('q='.strtolower($a->ref)))->toBe([$a->ref])
        ->and($refs('q=Landlord+Sani&role=tenant'))->toBe($sorted([$a->ref, $b->ref, $c->ref]))
        ->and($refs('role=landlord'))->toBe([]);

    // Counts ignore the status chip but respect role/estate/search, so the chips stay honest.
    $counts = $this->getJson('/api/v1/lettings?status=held&estate=Ungwan+Rimi')->json('data.counts');
    expect($counts)->toMatchArray(['all' => 1, 'held' => 1, 'needs_me' => 0]);

    // A resolver sees only the disputed letting; a stranger sees none.
    Sanctum::actingAs($this->resolver);
    expect(collect($this->getJson('/api/v1/lettings')->json('data.lettings'))->pluck('ref')->all())->toBe([$c->ref]);
    expect($this->getJson('/api/v1/lettings?status=needs_me')->json('data.counts.needs_me'))->toBe(1);
    Sanctum::actingAs($this->stranger);
    expect($this->getJson('/api/v1/lettings')->json('data.lettings'))->toBe([]);
});

test('lettings list: pages with per_page and page, and refuses unknown or invalid params by name', function (): void {
    waDraft();
    waDraft(['street_address' => '2 Second Road']);
    waDraft(['street_address' => '3 Third Road']);
    Sanctum::actingAs($this->tenant);

    $one = $this->getJson('/api/v1/lettings?per_page=2&page=1')->assertOk();
    $two = $this->getJson('/api/v1/lettings?per_page=2&page=2')->assertOk();
    expect($one->json('data.lettings'))->toHaveCount(2)->and($one->json('data.page.has_more'))->toBeTrue()->and($one->json('data.page.total'))->toBe(3)
        ->and($two->json('data.lettings'))->toHaveCount(1)->and($two->json('data.page.has_more'))->toBeFalse();

    $this->getJson('/api/v1/lettings?sort=asc')->assertStatus(422)->assertJsonPath('error.fields.sort.0', fn ($v) => str_contains((string) $v, 'sort'));
    $this->getJson('/api/v1/lettings?status=weird')->assertStatus(422);
    $this->getJson('/api/v1/lettings?per_page=500')->assertStatus(422);
});

// 3 · Letting detail extras --------------------------------------------------------------------------------------------

test('detail: timeline, part payments, evidence and window.extended_once for a disputed letting', function (): void {
    $letting = waDraft();
    waLock($letting);
    Sanctum::actingAs($this->tenant);
    $this->postJson("/api/v1/lettings/{$letting->ref}/checkout", [])->assertOk();
    $va = VirtualAccount::query()->where('letting_id', $letting->id)->firstOrFail();
    foreach ([[40_000_000, 9101], [(int) $letting->total_hold_minor - 40_000_000, 9102]] as [$amount, $id]) {
        $payload = app(SandboxVirtualAccount::class)->simulateTransfer($va, $amount, $id);
        $this->postJson('/api/v1/webhooks/nip', $payload, ['x-paystack-signature' => hash_hmac('sha512', (string) json_encode($payload, JSON_THROW_ON_ERROR), 'whsec_test_maigida')])->assertOk();
    }
    $letting->refresh();
    app(HandoverService::class)->flatReady($this->landlord, $letting);
    app(HandoverService::class)->keysReady($this->agent, $letting);
    app(DisputeService::class)->open($this->tenant, $letting, [['type' => 'photo', 'key' => 'secret/key-1.jpg'], ['type' => 'video', 'key' => 'secret/key-2.mp4']], ['keys_do_not_open']);

    $data = $this->getJson("/api/v1/lettings/{$letting->ref}")->assertOk()->json('data');
    $keys = array_column($data['timeline'], 'event_key');
    expect($keys)->toContain('letting_drafted', 'landlord_locked', 'transfer_received', 'funded', 'dispatch', 'arrive', 'dispute')
        ->and($data['timeline'][0])->toHaveKeys(['at', 'actor_name', 'actor_role', 'event_key', 'label'])
        ->and(array_column($data['timeline'], 'at'))->toBe(collect(array_column($data['timeline'], 'at'))->sort()->values()->all());
    $locked = collect($data['timeline'])->firstWhere('event_key', 'landlord_locked');
    expect($locked['actor_name'])->toBe('Landlord Sani')->and($locked['actor_role'])->toBe('landlord');

    expect($data['part_payments'])->toHaveCount(2)
        ->and($data['part_payments'][0])->toHaveKeys(['at', 'amount_minor', 'amount_display', 'source_bank_last4', 'matched'])
        ->and($data['part_payments'][0]['amount_minor'])->toBe(40_000_000)->and($data['part_payments'][0]['matched'])->toBeTrue();

    expect($data['evidence'])->toHaveCount(2)->and($data['evidence'][0])->toHaveKeys(['kind', 'label', 'at'])
        ->and(array_column($data['evidence'], 'kind'))->toBe(['photo', 'video'])
        ->and(json_encode($data['evidence']))->not->toContain('secret/key');
    expect(json_encode($data['timeline']))->not->toContain('secret/key');
});

test('detail: extended_once flips after the tenant extends, and only parties and the resolver can read it', function (): void {
    $letting = waDraft();
    waArrive($letting);
    Sanctum::actingAs($this->tenant);
    expect($this->getJson("/api/v1/lettings/{$letting->ref}")->json('data.window.extended_once'))->toBeFalse();
    $this->postJson("/api/v1/lettings/{$letting->ref}/extend", [])->assertOk();
    expect($this->getJson("/api/v1/lettings/{$letting->ref}")->json('data.window.extended_once'))->toBeTrue();
    $timeline = $this->getJson("/api/v1/lettings/{$letting->ref}")->json('data.timeline');
    expect(array_column($timeline, 'event_key'))->toContain('window_extended');

    Sanctum::actingAs($this->stranger);
    $this->getJson("/api/v1/lettings/{$letting->ref}")->assertNotFound();
});

test('detail: the source bank last four is shown to the tenant only', function (): void {
    $letting = waDraft();
    waLock($letting);
    Sanctum::actingAs($this->tenant);
    $this->postJson("/api/v1/lettings/{$letting->ref}/checkout", [])->assertOk();
    $va = VirtualAccount::query()->where('letting_id', $letting->id)->firstOrFail();
    $payload = app(SandboxVirtualAccount::class)->simulateTransfer($va, 10_000_000, 9201);
    $payload['data']['authorization'] = ['sender_bank_account_number' => '0123451180'];
    $this->postJson('/api/v1/webhooks/nip', $payload, ['x-paystack-signature' => hash_hmac('sha512', (string) json_encode($payload, JSON_THROW_ON_ERROR), 'whsec_test_maigida')])->assertOk();

    expect($this->getJson("/api/v1/lettings/{$letting->ref}")->json('data.part_payments.0.source_bank_last4'))->toBe('1180');
    Sanctum::actingAs($this->landlord);
    $seen = $this->getJson("/api/v1/lettings/{$letting->ref}")->json('data.part_payments.0');
    expect($seen['source_bank_last4'])->toBeNull()->and(json_encode($seen))->not->toContain('0123451180');
});

// 4 · Explore ---------------------------------------------------------------------------------------------------------

test('explore: filters by state, city, bedrooms, all-in budget range and verified_only; every card names its lister', function (): void {
    $kd = waListing(['bedrooms' => 2]);
    $kdBig = waListing(['bedrooms' => 3, 'rent_minor' => 400_000_000, 'street_address' => '1 Big Road']);
    $la = waListing(['state' => 'LA', 'city' => 'Lagos', 'neighborhood' => 'Lekki', 'street_address' => '2 Lekki Road', 'caution_minor' => 0]);
    $mine = [$kd->id, $kdBig->id, $la->id];
    // The external feed adds its own seeded flats; only the three created here are compared.
    $ids = fn (string $q): array => collect($this->getJson('/api/v1/listings?'.$q)->assertOk()->json('data.listings'))->pluck('id')->intersect($mine)->sort()->values()->all();

    expect($ids('state=KD'))->toBe([$kd->id, $kdBig->id])
        ->and($ids('state=LA'))->toBe([$la->id])
        ->and($ids('city=Kaduna&bedrooms=3'))->toBe([$kdBig->id])
        ->and($ids('min_total_year_one_minor='.($kd->total_year_one_minor + 1)))->toBe(collect([$kdBig->id, $la->id])->filter(fn ($i) => Listing::find($i)->total_year_one_minor > $kd->total_year_one_minor)->sort()->values()->all())
        ->and($ids('max_total_year_one_minor='.$kd->total_year_one_minor.'&state=KD'))->toBe([$kd->id])
        ->and($ids('verified_only=1'))->toBe([]);
    $external = $this->getJson('/api/v1/listings')->json('data.listings');

    $card = collect($this->getJson('/api/v1/listings?state=KD')->json('data.listings'))->firstWhere('id', $kd->id);
    expect($card['all_in_minor'])->toBe((int) $kd->total_year_one_minor)->and($card['all_in_display'])->toBe($card['total_year_one_display'])
        ->and($card['listed_by'])->toBe(['name' => 'Agent Musa', 'role' => 'agent'])
        ->and($card['landlord'])->toBe(['name' => 'Landlord Sani', 'linked' => true])
        ->and($this->getJson('/api/v1/listings')->json('data.total'))->toBe(count($external));

    $this->getJson('/api/v1/listings?min_total_year_one_minor=9&max_total_year_one_minor=3')->assertStatus(422);
    $this->getJson('/api/v1/listings?colour=red')->assertStatus(422)->assertJsonPath('error.fields.colour.0', fn ($v) => str_contains((string) $v, 'colour'));
});

test('explore: states can include the count of available listings, and unknown includes are refused', function (): void {
    waListing();
    waListing(['street_address' => '8 Another Road']);
    waListing(['state' => 'LA', 'city' => 'Lagos', 'street_address' => '2 Lekki Road', 'caution_minor' => 0]);
    $held = waListing(['street_address' => '77 Held Road']);
    Listing::query()->whereKey($held->id)->update(['status' => 'held']);

    $plain = $this->getJson('/api/v1/states')->assertOk()->json('data.states');
    expect($plain[0])->not->toHaveKey('listings_count');

    $states = collect($this->getJson('/api/v1/states?include=counts')->assertOk()->json('data.states'));
    expect($states->firstWhere('code', 'KD')['listings_count'])->toBe(2)->and($states->firstWhere('code', 'LA')['listings_count'])->toBe(1)
        ->and($states->firstWhere('code', 'KN')['listings_count'])->toBe(0);
    $this->getJson('/api/v1/states?include=everything')->assertStatus(422);
});

// 5 · Live check --------------------------------------------------------------------------------------------------------

test('live listing check: flags an over-cap agency fee for unsaved values and saves nothing', function (): void {
    Sanctum::actingAs($this->landlord);
    $before = DB::table('quote_checks')->count();
    $listings = Listing::query()->count();

    $res = $this->postJson('/api/v1/listings/check', [
        'state' => 'KD', 'rent_minor' => 250_000_000, 'agency_fee_minor' => 50_000_000, 'legal_fee_minor' => 25_000_000, 'caution_minor' => 37_500_000,
    ])->assertOk();
    $data = $res->json('data');
    expect($data['verdict'])->toBe('flagged')
        ->and(collect($data['violations'])->pluck('code')->all())->toContain('agency_over_cap')
        ->and($data['violations'][0])->toHaveKeys(['code', 'message', 'label', 'legal_status', 'detail'])
        ->and(collect($data['lines'])->pluck('key')->all())->toBe(['rent', 'agency', 'legal', 'caution'])
        ->and($data['legal_total_minor'])->toBeInt()->and($data['legal_total_display'])->toBeString()
        ->and($data['savings_minor'])->toBeGreaterThan(0)->and($data['id'])->toBeNull();
    expect(DB::table('quote_checks')->count())->toBe($before)->and(Listing::query()->count())->toBe($listings);

    $clean = $this->postJson('/api/v1/listings/check', ['state' => 'KD', 'rent_minor' => 250_000_000, 'agency_fee_bps' => 1000, 'legal_fee_minor' => 0, 'caution_minor' => 0])->assertOk();
    expect($clean->json('data.violations'))->toBe([]);
});

test('live listing check: strict input, money as integers, throttled', function (): void {
    Sanctum::actingAs($this->landlord);
    $this->postJson('/api/v1/listings/check', ['state' => 'KD', 'rent_minor' => 100, 'agency_fee_minor' => 0, 'colour' => 'red'])
        ->assertStatus(422)->assertJsonPath('error.fields.colour.0', fn ($v) => str_contains((string) $v, 'colour'));
    $this->postJson('/api/v1/listings/check', ['state' => 'KD', 'rent_minor' => 1500.5, 'agency_fee_minor' => 0])->assertStatus(422);
    $this->postJson('/api/v1/listings/check', ['state' => 'XX', 'rent_minor' => 1_000_000, 'agency_fee_minor' => 0])->assertStatus(422);
    $this->postJson('/api/v1/listings/check', ['state' => 'KD', 'rent_minor' => 1_000_050, 'agency_fee_minor' => 0])->assertStatus(422);

    auth()->forgetGuards();
    $this->postJson('/api/v1/listings/check', [])->assertUnauthorized();

    Sanctum::actingAs($this->landlord);
    $last = 200;
    for ($i = 0; $i < 61 && $last !== 429; $i++) {
        $last = $this->postJson('/api/v1/listings/check', ['state' => 'KD', 'rent_minor' => 1_000_000, 'agency_fee_minor' => 0])->status();
    }
    expect($last)->toBe(429);
});

// 6 · Inbox -------------------------------------------------------------------------------------------------------------

test('inbox: unread_count is what was unread before this page marked it read, and kind filters the page', function (): void {
    $now = now()->toIso8601String();
    foreach (['transfer', 'transfer', 'locked', 'window'] as $kind) {
        DB::table('sms_messages')->insert([
            'workspace_id' => $this->tenant->workspace_id, 'deal_id' => null, 'to_role' => 'member', 'to_user_id' => $this->tenant->id,
            'kind' => $kind, 'body' => "A {$kind} notice", 'queued_at' => $now, 'delivered_at' => $now,
        ]);
    }
    Sanctum::actingAs($this->tenant);

    $res = $this->getJson('/api/v1/inbox?kind=transfer')->assertOk();
    expect($res->json('data.messages'))->toHaveCount(2)->and(array_unique(array_column($res->json('data.messages'), 'kind')))->toBe(['transfer'])
        ->and($res->json('data.unread_count'))->toBe(4);
    // Only what the page showed is marked read.
    expect($this->getJson('/api/v1/inbox/unread')->json('data.unread'))->toBe(2);

    $all = $this->getJson('/api/v1/inbox')->assertOk();
    expect($all->json('data.unread_count'))->toBe(2)->and(count($all->json('data.messages')))->toBeGreaterThanOrEqual(4);
    expect($this->getJson('/api/v1/inbox')->json('data.unread_count'))->toBe(0);

    $this->getJson('/api/v1/inbox?kind=Not+A+Kind')->assertStatus(422);
    $this->getJson('/api/v1/inbox?colour=red')->assertStatus(422)->assertJsonPath('error.fields.colour.0', fn ($v) => str_contains((string) $v, 'colour'));
    $this->getJson('/api/v1/inbox?page=1')->assertOk();
});

test('today: extend_window appears for the tenant only inside the last 24 hours of the key test window, and not after it is used', function (): void {
    $clock = new \WardenKobo\Clock\FakeClock(\Carbon\CarbonImmutable::parse('2026-12-01T10:00:00+01:00'));
    app()->instance(\WardenKobo\Workspace\Engine::BASE_CLOCK, $clock);
    $letting = waDraft();
    waArrive($letting);
    expect(waKinds(waToday($this->tenant)))->toBe(['test_keys']);

    $clock->advanceSeconds(35 * 86400); // the window ends five days after the tenancy start (6 Jan 2027, 00:00): 14 hours left
    $kinds = waKinds(waToday($this->tenant));
    expect($kinds)->toContain('extend_window')->and($kinds)->toContain('test_keys')->and(waKinds(waToday($this->agent)))->toBe(['enter_code']);

    Sanctum::actingAs($this->tenant);
    $this->postJson("/api/v1/lettings/{$letting->ref}/extend", [])->assertOk();
    expect(waKinds(waToday($this->tenant)))->toBe(['test_keys']);
});

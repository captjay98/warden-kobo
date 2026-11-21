<?php

declare(strict_types=1);

use App\Catalog\CatalogQuery;
use App\Catalog\OrderRefusedException;
use App\Deals\OrderDrafting;
use App\Livewire\FarmGate;
use App\Livewire\HaulageCode;
use App\Livewire\HaulageJob;
use App\Livewire\MillDispatch;
use App\Livewire\OrderApproval;
use App\Livewire\OrderTracking;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Support\Members;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\UnauthorizedActorException;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Parties\Parties;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Queries\LedgerVerifier;
use WardenKobo\Workspace\CurrentWorkspace;

// 18.1 (R22, R22.13, R23.9, R20.25): InputRun's orders run on members. The role of every action comes from PartyGate.

uses(DatabaseMigrations::class);

beforeEach(function () {
    Storage::fake('local');
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
});
afterEach(fn () => CurrentWorkspace::clear());

it('makes a farm profile and a farm-gate grant when a farmer signs up', function () {
    $farmer = Members::farmer('Ada');

    $farm = DB::table('farm_profiles')->where('user_id', $farmer->id)->first();
    expect($farm->farm_gate_ref)->toBe("farmgate:u{$farmer->id}")
        ->and((int) $farm->limit_minor)->toBe(19_000_000)
        ->and(DB::table('wk_grants')->where('user_id', $farmer->id)->where('role', 'destination')->value('scope_ref'))->toBe("farmgate:u{$farmer->id}");
});

it('offers no mill in the live workspace until it has a mill member, an accepted driver and both accounts', function () {
    Members::live();
    expect(CatalogQuery::search('layer feed'))->toBe([]);

    $team = Members::mill(driverAccepts: false); // the driver has only a pending invite
    expect(CatalogQuery::search('layer feed'))->toBe([]);

    $team2 = Members::mill('Ibadan Agro Feeds');
    expect(collect(CatalogQuery::search('layer feed'))->pluck('mill')->all())->toBe(['Ibadan Agro Feeds']);
});

it('refuses an order for a mill with no accepted driver (R23.9)', function () {
    $farmer = Members::farmer();
    Members::mill(driverAccepts: false);
    $item = (int) DB::table('catalog_items')->where('workspace_id', $farmer->workspace_id)->value('id');

    expect(fn () => app(OrderDrafting::class)->draft([['item_id' => $item, 'qty' => 2]], 'standard', DraftOrigin::App, null, null, null, null, null, $farmer))
        ->toThrow(OrderRefusedException::class);
});

it('records the farmer as proposer, approver and buyer, the mill as seller and its driver as carrier', function () {
    $team = Members::mill();
    $farmer = Members::farmer();
    $draft = Members::order($farmer);

    $holders = app(Parties::class)->holders($draft->id);
    expect($holders)->toBe(['proposer' => $farmer->id, 'approver' => $farmer->id, 'buyer' => $farmer->id, 'seller' => $team['mill']->id, 'carrier' => $team['driver']->id])
        ->and($draft->payload['parties']['seller'])->toBe("user:{$team['mill']->id}")
        ->and($draft->payload['locations']['destination'])->toBe("farmgate:u{$farmer->id}")
        ->and($draft->payload['total_minor'])->toBe(18_700_000);
});

it('shows an order only to its parties: another farmer gets not found', function () {
    Members::mill();
    $farmer = Members::farmer('Ada');
    $other = Members::farmer('Bola');
    $draft = Members::order($farmer);

    $this->actingAs($other)->get('/orders/'.$draft->ref.'/pay')->assertNotFound();
    $this->actingAs($other)->get('/o/'.$draft->token)->assertNotFound();
    $this->actingAs($farmer)->get('/o/'.$draft->token)->assertOk()->assertSee('Approve this exact order');
});

it('runs a whole order through the members: approve, dispatch, arrive, release', function () {
    $team = Members::mill();
    $farmer = Members::farmer();
    $draft = Members::order($farmer);

    Livewire::actingAs($farmer)->test(OrderApproval::class, ['ref' => $draft->ref])->call('approve');
    $deal = DB::table('escrow_deals')->first();
    expect($deal->state)->toBe('funded')
        ->and(DB::table('warden_approvals')->where('draft_id', $draft->id)->value('approver_ref'))->toBe("user:{$farmer->id}");

    // The farmer is not the mill: the dispatch screen is theirs to see only as a party, and the event is refused.
    expect(fn () => Livewire::actingAs($farmer)->test(MillDispatch::class, ['ref' => $draft->ref])
        ->set('photo', UploadedFile::fake()->image('t.jpg'))->set('sealed', true)->set('carrier_phone', '08012345678')->call('submit'))
        ->toThrow(UnauthorizedActorException::class);

    Livewire::actingAs($team['mill'])->test(MillDispatch::class, ['ref' => $draft->ref])
        ->set('photo', UploadedFile::fake()->image('t.jpg'))->set('sealed', true)->set('carrier_phone', '08012345678')->call('submit');
    Livewire::actingAs($team['driver'])->test(HaulageJob::class, ['ref' => $draft->ref])->call('logArrival');
    expect(DB::table('escrow_deals')->value('state'))->toBe('arrived');

    $codes = app(PartyGate::class)->issueCodes($farmer, \WardenKobo\Escrow\Deal::findByDraft((int) $farmer->workspace_id, $draft->id));
    Livewire::actingAs($team['driver'])->test(HaulageCode::class, ['ref' => $draft->ref])->set('code', $codes['release'])->call('submit')->assertSet('outcome', 'Released');

    expect(DB::table('escrow_deals')->value('state'))->toBe('completed_released');
    $report = LedgerVerifier::verify((int) $farmer->workspace_id, (int) $deal->id);
    expect(collect($report['checks'])->every(fn ($c) => $c['passed'] ?? $c['ok'] ?? false))->toBeTrue();
});

it('refuses a non-party on every screen and a wrong role on the action (non-party matrix)', function () {
    $team = Members::mill();
    $farmer = Members::farmer();
    $stranger = Members::farmer('Stranger');
    $draft = Members::order($farmer);
    Livewire::actingAs($farmer)->test(OrderApproval::class, ['ref' => $draft->ref])->call('approve');

    foreach (['track', 'dispatch', 'job', 'gate', 'code', 'return', 'collect', 'resolve'] as $screen) {
        $this->actingAs($stranger)->get("/orders/{$draft->ref}".($screen === 'track' ? '' : "/{$screen}"))->assertNotFound();
    }
    // A party of the wrong role: the driver cannot approve or cancel, the mill cannot open the farmer's gate.
    $this->actingAs($team['mill'])->get("/orders/{$draft->ref}/gate")->assertNotFound();
    $this->actingAs($team['mill'])->get("/orders/{$draft->ref}/resolve")->assertNotFound();
    $deal = \WardenKobo\Escrow\Deal::findByDraft((int) $farmer->workspace_id, $draft->id);
    expect(fn () => app(PartyGate::class)->apply($team['driver'], $deal, EscrowEvent::Cancel, 'k'))->toThrow(UnauthorizedActorException::class)
        ->and(fn () => app(PartyGate::class)->apply($stranger, $deal, EscrowEvent::Cancel, 'k2'))->toThrow(NotFoundHttpException::class);
});

it('sends a member to the screen of their role from the tracking page', function () {
    $team = Members::mill();
    $farmer = Members::farmer();
    $draft = Members::order($farmer);
    Livewire::actingAs($farmer)->test(OrderApproval::class, ['ref' => $draft->ref])->call('approve');

    Livewire::actingAs($team['mill'])->test(OrderTracking::class, ['ref' => $draft->ref])->assertRedirectToRoute('orders.dispatch', ['ref' => $draft->ref]);
    Livewire::actingAs($team['driver'])->test(OrderTracking::class, ['ref' => $draft->ref])->assertRedirectToRoute('orders.job', ['ref' => $draft->ref]);
});

it('still needs the farmer\'s own session to approve: a bearer token riding on it is refused (R20.25)', function () {
    Members::mill();
    $farmer = Members::farmer();
    $draft = Members::order($farmer);

    $this->withHeader('Authorization', 'Bearer abc')->get('/o/'.$draft->token)->assertRedirect(); // no session: sent to sign in
    $this->actingAs($farmer)->withHeader('Authorization', 'Bearer abc')->get('/o/'.$draft->token)->assertForbidden();
});

it('keeps a farmer\'s chat to themselves in the live workspace', function () {
    Members::mill();
    $a = Members::farmer('Ada');
    $b = Members::farmer('Bola');
    DB::table('agent_messages')->insert(['workspace_id' => $a->workspace_id, 'user_id' => $a->id, 'role' => 'user', 'body' => 'secret feed plan', 'created_at' => now(), 'updated_at' => now()]);

    Livewire::actingAs($b)->test(\App\Livewire\AgentChat::class)->assertDontSee('secret feed plan');
    Livewire::actingAs($a)->test(\App\Livewire\AgentChat::class)->assertSee('secret feed plan');
});

it('lets the agent draft only for its farmer, and hides other farmers\' orders from its tools', function () {
    $team = Members::mill();
    $a = Members::farmer('Ada');
    $b = Members::farmer('Bola');
    $ws = (int) $a->workspace_id;
    $item = Members::itemId();
    $ctx = fn ($u) => \WardenKobo\Mcp\Context\ToolContext::forApp($ws, $u->id);

    $made = app(\App\Mcp\Tools\DraftOrder::class)->invoke($ctx($a), ['lines' => [['catalog_item_id' => $item, 'qty' => 3]], 'delivery_option' => 'standard']);
    expect($made->isError)->toBeFalse();
    $ref = (string) $made->data['order_ref'];

    $holders = app(Parties::class)->holders((int) DB::table('warden_drafts')->where('ref', $ref)->value('id'));
    expect($holders['approver'])->toBe($a->id)->and($holders['seller'])->toBe($team['mill']->id);

    expect(collect(app(\App\Mcp\Tools\ListMyOrders::class)->invoke($ctx($a), [])->data['orders'])->pluck('order_ref')->all())->toBe([$ref])
        ->and(app(\App\Mcp\Tools\ListMyOrders::class)->invoke($ctx($b), [])->data['orders'])->toBe([])
        ->and(app(\App\Mcp\Tools\GetOrderStatus::class)->invoke($ctx($b), ['order_ref' => $ref])->isError)->toBeTrue()
        ->and(app(\App\Mcp\Tools\ExplainOrder::class)->invoke($ctx($b), ['order_ref' => $ref])->isError)->toBeTrue()
        ->and(app(\App\Mcp\Tools\CancelDraft::class)->invoke($ctx($b), ['order_ref' => $ref])->isError)->toBeTrue()
        ->and(DB::table('warden_drafts')->where('ref', $ref)->value('cancelled_at'))->toBeNull();
});

it('B2: feed mill staff opening the return screen get not-allowed, never a 500, and the exception maps to 403', function () {
    $team = Members::mill();
    $farmer = Members::farmer();
    $draft = Members::order($farmer);
    Livewire::actingAs($farmer)->test(OrderApproval::class, ['ref' => $draft->ref])->call('approve');

    $this->actingAs($team['mill'])->get("/orders/{$draft->ref}/return")->assertForbidden();
    $this->actingAs($team['driver'])->get("/orders/{$draft->ref}/return")->assertOk(); // the carrier may log the return
    $deal = \WardenKobo\Escrow\Deal::findByDraft((int) $farmer->workspace_id, $draft->id);
    expect(app(\Illuminate\Contracts\Debug\ExceptionHandler::class)->render(request(), new UnauthorizedActorException(EscrowEvent::ReturnLogged, 'seller'))->getStatusCode())->toBe(403)
        ->and(DB::table('escrow_deals')->where('id', $deal->id)->value('state'))->toBe('funded');
});

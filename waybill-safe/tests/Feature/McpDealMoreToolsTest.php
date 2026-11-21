<?php

declare(strict_types=1);

use App\Deals\ShareMessage;
use App\Mcp\Tools\CancelDealLink;
use App\Mcp\Tools\DraftDealLink;
use App\Mcp\Tools\ExplainDeal;
use App\Mcp\Tools\GetDealStatus;
use App\Mcp\Tools\ListMyDeals;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\Support\Deals;
use Tests\Support\Judge;
use WardenKobo\Clock\SystemClock;
use WardenKobo\Clock\WorkspaceClock;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Gateway\DraftGateway;
use WardenKobo\Mcp\Tools\VerifyLedger;
use WardenKobo\Workspace\CurrentWorkspace;

// 10B.2 (R20.19, R20.10): share_message, cancel_deal_link, explain_deal, get_deal_status, list_my_deals, verify_ledger.

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

function wkCtx(int $ws, bool $gateway = true): ToolContext
{
    $gw = $gateway ? DraftGateway::forWorkspace($ws, new WorkspaceClock(new SystemClock(), 0), 'Kiro', null, 'mcp:0') : null;

    return new ToolContext($ws, null, null, 'mcp:waybill-safe', DraftOrigin::Mcp, 'Kiro', $gw, 'waybill-safe');
}

function wkMcpDraft(int $ws): array
{
    $r = (new DraftDealLink())->invoke(wkCtx($ws), ['item' => 'HP EliteBook', 'price_naira' => '150000', 'carrier_fee_naira' => '5000', 'origin_park' => 'jibowu', 'destination_park' => 'kawo']);

    return $r->data;
}

it('share_message returns the text V2 shares, with the link and the three steps', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $ws = (int) $judge->workspace_id;
    $d = wkMcpDraft($ws);

    $r = (new App\Mcp\Tools\ShareMessageTool())->invoke(wkCtx($ws, false), ['deal_ref' => $d['deal_ref']]);

    expect($r->isError)->toBeFalse()
        ->and($r->data['text'])->toBe(ShareMessage::text($d['link']))
        ->and($r->data['text'])->toContain($d['link'])
        ->and($r->data['steps'])->toHaveCount(3)
        ->and($r->data['whatsapp_url'])->toBe(ShareMessage::whatsappUrl($d['link']));
    expect((string) view('livewire.create-deal', ['link' => $d['link'], 'ref' => $d['deal_ref'], 'plan' => null, 'problem' => null, 'parks' => config('parks.list'), 'error' => null, 'item' => '', 'price_naira' => '', 'carrier_fee_naira' => '', 'origin' => 'jibowu', 'destination' => 'kawo', 'windows' => \WardenKobo\Escrow\DealWindows::defaults(), 'bounds' => ['dispatch' => ['min' => 12, 'max' => 72], 'transit' => ['min' => 12, 'max' => 168]]]))
        ->toContain(e(ShareMessage::whatsappUrl($d['link'])));
});

it('share_message says Not found for an unknown ref and for another workspace', function () {
    $a = Judge::make('A');
    $b = Judge::make('B');
    Judge::enter($a);
    $d = wkMcpDraft((int) $a->workspace_id);
    Judge::enter($b);

    $r = (new App\Mcp\Tools\ShareMessageTool())->invoke(wkCtx((int) $b->workspace_id, false), ['deal_ref' => $d['deal_ref']]);

    expect($r->isError)->toBeTrue()->and($r->message)->toBe('Not found.');
});

it('cancel_deal_link cancels an open draft, is repeatable, and is refused on an approved deal with a clear message', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $ws = (int) $judge->workspace_id;
    $d = wkMcpDraft($ws);

    $r = (new CancelDealLink())->invoke(wkCtx($ws), ['deal_ref' => $d['deal_ref']]);
    $again = (new CancelDealLink())->invoke(wkCtx($ws), ['deal_ref' => $d['deal_ref']]);

    expect($r->isError)->toBeFalse()->and($again->isError)->toBeFalse()
        ->and(DB::table('warden_drafts')->where('ref', $d['deal_ref'])->value('cancelled_at'))->not->toBeNull()
        ->and(DB::table('kobo_entries')->count())->toBe(0);

    $funded = Deals::funded($judge);
    $refused = (new CancelDealLink())->invoke(wkCtx($ws), ['deal_ref' => $funded['draft']->ref]);
    expect($refused->isError)->toBeTrue()->and($refused->message)->toContain('already approved');
});

it('explain_deal tells the vendor what each outcome pays', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $ws = (int) $judge->workspace_id;
    $d = wkMcpDraft($ws);

    $r = (new ExplainDeal())->invoke(wkCtx($ws, false), ['deal_ref' => $d['deal_ref']]);

    expect($r->isError)->toBeFalse()
        ->and(array_keys($r->data['outcomes']))->toBe(['release', 'reject_returned', 'not_returned'])
        ->and($r->data['outcomes']['release']['sentences'])->toContain('You receive ₦147,750')
        ->and($r->data['outcomes']['reject_returned']['sentences'])->toContain('You receive nothing; the parcel is on its way back to you')
        ->and($r->data['outcomes']['not_returned']['sentences'])->toContain('You receive ₦147,750');
});

it('get_deal_status returns the next step for the vendor and the blocked flag', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $ws = (int) $judge->workspace_id;
    $d = wkMcpDraft($ws);
    $open = (new GetDealStatus())->invoke(wkCtx($ws, false), ['deal_ref' => $d['deal_ref']]);

    $funded = Deals::funded($judge);
    $live = (new GetDealStatus())->invoke(wkCtx($ws, false), ['deal_ref' => $funded['draft']->ref]);

    expect($open->data['state'])->toBe('drafted')->and($open->data['payment_blocked'])->toBeFalse()
        ->and($live->data['state'])->toBe('funded')->and($live->data['next_step'])->not->toBeNull()
        ->and($live->data['next_step']['role'])->toBe('seller')->and($live->data['payment_blocked'])->toBeFalse();
});

it('list_my_deals lists this workspace newest first and never another judge\'s', function () {
    $a = Judge::make('A');
    $b = Judge::make('B');
    Judge::enter($a);
    $first = wkMcpDraft((int) $a->workspace_id);
    $second = wkMcpDraft((int) $a->workspace_id);
    Judge::enter($b);
    wkMcpDraft((int) $b->workspace_id);
    Judge::enter($a);

    $r = (new ListMyDeals())->invoke(wkCtx((int) $a->workspace_id, false), []);

    expect(collect($r->data['deals'])->pluck('deal_ref')->all())->toBe([$second['deal_ref'], $first['deal_ref']])
        ->and($r->data['deals'][0])->toHaveKeys(['deal_ref', 'item', 'state', 'buyer_pays', 'fingerprint'])
        ->and($r->data['deals'][0])->not->toHaveKey('link');
});

it('verify_ledger is the shared tool: a draft has no money moved and a funded deal checks out', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $ws = (int) $judge->workspace_id;
    $d = wkMcpDraft($ws);
    $funded = Deals::funded($judge);

    $draftOnly = (new VerifyLedger())->invoke(wkCtx($ws, false), ['ref' => $d['deal_ref']]);
    $live = (new VerifyLedger())->invoke(wkCtx($ws, false), ['ref' => $funded['draft']->ref]);

    expect($draftOnly->data['note'])->toBe('No money has moved for this draft.')->and($live->data['ok'])->toBeTrue();
});

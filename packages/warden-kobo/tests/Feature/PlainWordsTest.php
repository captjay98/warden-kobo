<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use WardenKobo\Escrow\Breakdown;
use WardenKobo\Escrow\DealState;
use WardenKobo\Escrow\MoneyPlan;
use WardenKobo\Escrow\PayoutPlanner;
use WardenKobo\Escrow\PlainWords;
use WardenKobo\Escrow\PlanInput;
use WardenKobo\Testing\PlainWordsConsistency;
use WardenKobo\Warden\Warden;

// 9A.7 (R19.6, design 18.5): sentences and breakdown rows come from the plan's legs and cannot drift from them.

beforeEach(fn () => app('translator')->addNamespace('wkfixture', dirname(__DIR__).'/Fixtures/lang'));

function wkPlanFor(int $item = 15_000_000, int $carrier = 500_000, int $bps = 150): array
{
    return Warden::previewPayload([
        'parties' => ['approver' => 'buyer:1', 'proposer' => 'seller:1', 'seller' => 'seller:1', 'carrier' => 'carrier:1'],
        'item' => ['description' => 'x', 'amount_minor' => $item],
        'carrier_fee_minor' => $carrier, 'fee_bps' => $bps, 'payout_accounts' => [],
    ]);
}

it('builds the sentences of the viewer from the plan legs', function () {
    $plan = PayoutPlanner::projectDraft(wkPlanFor(), 'release');

    $seller = PlainWords::for($plan, 'seller', 'release', 'wkfixture');
    $carrier = PlainWords::for($plan, 'carrier', 'release', 'wkfixture');

    expect($seller)->toHaveCount(1)->and($seller[0]->text)->toBe('You receive ₦147,750')->and($seller[0]->amountMinor)->toBe(14_775_000)
        ->and($carrier[0]->text)->toBe('You are paid ₦5,000 for the trip')
        ->and(PlainWords::for($plan, 'buyer', 'release', 'wkfixture'))->toBe([]);
});

it('shows the odd-kobo amount with two decimals', function () {
    $plan = PayoutPlanner::projectDraft(wkPlanFor(15_000_100), 'release');

    expect(PlainWords::for($plan, 'seller', 'release', 'wkfixture')[0]->text)->toBe('You receive ₦147,750.98');
});

it('refuses a leg that has no sentence, so a language file cannot silently omit one', function () {
    $plan = new MoneyPlan(captures: [['role' => 'seller', 'ref' => 's', 'amount_minor' => 100]]);

    PlainWords::for($plan, 'seller', 'no_such_event', 'wkfixture');
})->throws(RuntimeException::class);

it('breakdown rows: buyer pays, platform fee, you receive', function () {
    $rows = Breakdown::rows(PayoutPlanner::projectDraft(wkPlanFor(), 'release'), 'seller', 'wkfixture');

    expect(array_map(fn ($r) => $r->text, $rows))->toBe(['Buyer pays ₦155,000', 'Platform fee − ₦2,250', 'You receive ₦147,750']);
});

it('renders the breakdown component with the same rows', function () {
    $plan = PayoutPlanner::projectDraft(wkPlanFor(), 'release');

    $html = Blade::render('<x-wk::breakdown :plan="$plan" viewer="seller" namespace="wkfixture" />', ['plan' => $plan]);

    expect($html)->toContain('Buyer pays ₦155,000')->toContain('Platform fee − ₦2,250')->toContain('You receive ₦147,750');
});

it('consistency: every 6.3 row x every viewer, both reference deals and the odd-kobo case, matches the legs', function () {
    expect(PlainWordsConsistency::violations('wkfixture'))->toBe([]);
});

it('consistency test goes red when a sentence amount is wrong (mutation proof)', function () {
    // A language file whose seller sentence is replaced by a hard-coded amount is caught.
    $dir = sys_get_temp_dir().'/wk-lang-'.bin2hex(random_bytes(4));
    mkdir($dir.'/en', 0777, true);
    $lang = require dirname(__DIR__).'/Fixtures/lang/en/outcomes.php';
    $lang['release']['seller'] = 'You receive ₦147,000';
    file_put_contents($dir.'/en/outcomes.php', '<?php return '.var_export($lang, true).';');
    app('translator')->addNamespace('wkmutant', $dir);

    expect(PlainWordsConsistency::violations('wkmutant'))->not->toBe([]);

    unlink($dir.'/en/outcomes.php');
    rmdir($dir.'/en');
    rmdir($dir);
});

it('the planner rows used by the consistency check are the real planner output', function () {
    $in = new PlanInput(wkPlanFor(), 15_500_000);
    $plan = PayoutPlanner::plan(DealState::Arrived, 'release', $in);

    expect($plan->total())->toBe(15_500_000);
});

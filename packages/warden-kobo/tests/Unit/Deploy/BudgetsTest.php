<?php

declare(strict_types=1);

use WardenKobo\Deploy\Budgets;

it('defines a Bedrock budget of USD 10 and an account budget of USD 25, both monthly cost budgets named warden-kobo-*', function () {
    [$bedrock, $account] = Budgets::definitions('owner@example.com');

    expect($bedrock['name'])->toBe('warden-kobo-bedrock-monthly')
        ->and($bedrock['budget']['BudgetLimit'])->toBe(['Amount' => '10', 'Unit' => 'USD'])
        ->and($bedrock['budget']['CostFilters'])->toBe(['Service' => ['Amazon Bedrock']])
        ->and($account['name'])->toBe('warden-kobo-account-monthly')
        ->and($account['budget']['BudgetLimit'])->toBe(['Amount' => '25', 'Unit' => 'USD'])
        ->and($account['budget'])->not->toHaveKey('CostFilters');
    foreach ([$bedrock, $account] as $b) {
        expect($b['budget']['TimeUnit'])->toBe('MONTHLY')->and($b['budget']['BudgetType'])->toBe('COST')
            ->and($b['budget']['BudgetName'])->toStartWith('warden-kobo-');
    }
});

it('alerts the given email at 80% actual and 100% forecast', function () {
    foreach (Budgets::definitions('owner@example.com') as $b) {
        $n = array_map(fn ($x) => [$x['Notification']['NotificationType'], $x['Notification']['Threshold'], $x['Notification']['ComparisonOperator'], $x['Subscribers']], $b['notifications']);
        expect($n)->toBe([
            ['ACTUAL', 80.0, 'GREATER_THAN', [['SubscriptionType' => 'EMAIL', 'Address' => 'owner@example.com']]],
            ['FORECASTED', 100.0, 'GREATER_THAN', [['SubscriptionType' => 'EMAIL', 'Address' => 'owner@example.com']]],
        ]);
    }
});

it('refuses something that is not an email address', function () {
    Budgets::definitions('not-an-email');
})->throws(InvalidArgumentException::class);

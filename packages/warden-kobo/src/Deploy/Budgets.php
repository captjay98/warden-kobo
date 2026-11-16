<?php

declare(strict_types=1);

namespace WardenKobo\Deploy;

/**
 * The two AWS Budgets of the live deploy (R28, design 16.3): a monthly cost budget filtered to Amazon Bedrock and one for the
 * whole account, each alerting one email at 80% actual and 100% forecast. Pure data: `bin/deploy --budgets <email>` sends it to
 * `aws budgets create-budget`, skipping a name that already exists. Names always start with `warden-kobo-`.
 */
final class Budgets
{
    public const PREFIX = 'warden-kobo-';

    /**
     * @return list<array{name: string, budget: array<string, mixed>, notifications: list<array<string, mixed>>}>
     */
    public static function definitions(string $email): array
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException("'{$email}' is not an email address.");
        }
        $notify = fn (string $type): array => [
            'Notification' => ['NotificationType' => $type, 'ComparisonOperator' => 'GREATER_THAN', 'Threshold' => $type === 'ACTUAL' ? 80.0 : 100.0, 'ThresholdType' => 'PERCENTAGE'],
            'Subscribers' => [['SubscriptionType' => 'EMAIL', 'Address' => $email]],
        ];
        $make = function (string $name, string $usd, array $filters) use ($notify): array {
            $budget = ['BudgetName' => $name, 'BudgetLimit' => ['Amount' => $usd, 'Unit' => 'USD'], 'TimeUnit' => 'MONTHLY', 'BudgetType' => 'COST'];
            if ($filters !== []) {
                $budget['CostFilters'] = $filters;
            }

            return ['name' => $name, 'budget' => $budget, 'notifications' => [$notify('ACTUAL'), $notify('FORECASTED')]];
        };

        return [
            $make(self::PREFIX.'bedrock-monthly', '10', ['Service' => ['Amazon Bedrock']]),
            $make(self::PREFIX.'account-monthly', '25', []),
        ];
    }
}

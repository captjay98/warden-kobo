<?php

declare(strict_types=1);

use App\Escrow\PayoutAccounts;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use WardenKobo\Workspace\JudgeSignup;

// R16.1, R14: a new judge's workspace comes with the sandbox payout accounts of the vendor and the driver.

uses(DatabaseMigrations::class);

it('seeds the vendor and driver payout accounts into a new judge workspace', function () {
    config()->set('warden-kobo.judge.access_code', 'code-1');
    config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');

    $account = app(JudgeSignup::class)->signUp('code-1', 'Ada', 'password-one', '127.0.0.1');

    $seller = PayoutAccounts::forParty($account->workspaceId, "seller:ws{$account->workspaceId}");
    $carrier = PayoutAccounts::forParty($account->workspaceId, "carrier:ws{$account->workspaceId}");
    expect($seller->bank)->toBe('Sample Bank')->and($seller->account_number_masked)->toBe('••••4417')
        ->and($carrier->bank)->toBe('Demo Wallet')->and($carrier->fingerprint)->not->toBe($seller->fingerprint);
});

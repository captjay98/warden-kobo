<?php

declare(strict_types=1);

use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature', 'Property');

/**
 * Fix 4: a stored upload row for `$user`, so a test can attach a media key the API will accept (an API attach needs a real
 * upload owned by the caller). Returns the key. No file is written; tests that read the file use POST /api/v1/media.
 */
function mediaKeyFor(\WardenKobo\Auth\WkUser $user, string $purpose = 'dispute_evidence', string $kind = 'photo'): string
{
    $key = 'media/'.$purpose.'/'.$user->id.'/'.bin2hex(random_bytes(20)).($kind === 'video' ? '.mp4' : '.jpg');
    \Illuminate\Support\Facades\DB::table('media_uploads')->insert([
        'workspace_id' => $user->workspace_id, 'user_id' => $user->id, 'purpose' => $purpose, 'kind' => $kind, 'key' => $key,
        'mime' => $kind === 'video' ? 'video/mp4' : 'image/jpeg', 'size_bytes' => 1, 'created_at' => now(), 'updated_at' => now(),
    ]);

    return $key;
}

/**
 * Fix 8: POST /verifications/bank compares the bank's name with the SIGNED-IN member's profile name, never with a name the
 * client sends. A test that used to send `account_name` now gives the member that name first (the profile), then posts without
 * it. One payout account belongs to one member, so when the number is already another member's, the leading digits change and
 * the last four stay (a fixture's name depends on the bank, not on the number).
 *
 * @param  array<string, mixed>  $body  bank, account_number, nin, id_kind?, account_name? (the profile name to give the caller)
 */
function postBank(array $body): \Illuminate\Testing\TestResponse
{
    $user = auth()->user();
    if (isset($body['account_name']) && $user !== null) {
        $user->forceFill(['name' => (string) $body['account_name']])->save();
    }
    unset($body['account_name']);
    $taken = fn (string $n): bool => \Illuminate\Support\Facades\DB::table('wk_payout_accounts')
        ->where('fingerprint', \WardenKobo\Accounts\PayoutAccountStore::fingerprint((string) $body['bank'], $n))
        ->where('user_id', '!=', (int) ($user?->id ?? 0))->exists();
    while ($taken((string) $body['account_number'])) {
        $body['account_number'] = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT).substr((string) $body['account_number'], -4);
    }

    return test()->postJson('/api/v1/verifications/bank', $body);
}

<?php

declare(strict_types=1);

namespace App\Mcp\Resources;

use App\Escrow\PayoutAccounts;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Resources\GuardedResource;

/** `waybillsafe://vendor-profile`: the vendor's name, the parks, and the payout account as a masked label and fingerprint (R8.6). */
final class VendorProfileResource extends GuardedResource
{
    protected string $uri = 'waybillsafe://vendor-profile';

    protected string $mimeType = 'text/markdown';

    protected string $description = 'The vendor profile: the parks and the payout account as a masked label with its fingerprint. The full account number is never stored.';

    protected function read(ToolContext $context): string
    {
        $account = PayoutAccounts::forParty($context->workspaceId, "seller:ws{$context->workspaceId}");
        $lines = ['# Vendor profile', '', '## Motor parks'];
        foreach ((array) config('parks') as $id => $park) {
            $lines[] = "- `{$id}`: {$park['name']}, {$park['city']}";
        }
        $lines[] = '';
        $lines[] = '## Payout account';
        $lines[] = $account === null
            ? 'No payout account is set for this vendor.'
            : "{$account->bank} {$account->account_number_masked} (fingerprint `{$account->fingerprint}`). Your AI cannot change it.";

        return implode("\n", $lines)."\n";
    }
}

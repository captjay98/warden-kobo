<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Services\Payments\IssuedVirtualAccount;

/**
 * Dedicated Virtual Account issuance for a letting's hold (MG-R6.1, design §6). Paystack
 * DVA-compatible: a dedicated NUBAN a tenant pays by normal NIP bank transfer. Deterministic
 * Sandbox driver by default; the live HTTP adapter is selected only when a deployment opts in.
 */
interface VirtualAccountInterface
{
    public function issue(int $workspaceId, int $lettingId, int $expectedMinor, int $attempt = 0): IssuedVirtualAccount;
}

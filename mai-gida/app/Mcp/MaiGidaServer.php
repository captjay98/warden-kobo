<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Mcp\Tools\CheckRentQuote;
use App\Mcp\Tools\DraftLetting;
use App\Mcp\Tools\GetLettingStatus;
use App\Mcp\Tools\ListMyLettings;
use App\Mcp\Tools\ListStateRulePacks;
use WardenKobo\Mcp\Resources\DealRulesResource;
use WardenKobo\Mcp\Servers\GuardedServer;
use WardenKobo\Mcp\Tools\VerifyLedger;

/** The member's AI door (MG-R8): it can check a rent quote, read the rule packs and draft an open deed. Only the tenant approves; only Warden pays. */
final class MaiGidaServer extends GuardedServer
{
    public const ABILITY = 'mcp:mai-gida';

    public const REVIEWED_TOOLS = [
        'check_rent_quote', 'draft_letting', 'get_letting_status', 'list_my_lettings', 'list_state_rule_packs', 'verify_ledger',
    ];

    protected string $name = 'mai-gida';

    protected string $version = '0.1.0';

    protected string $instructions = 'Your AI can draft. Only you can approve. Only Warden can pay. Check an agent\'s rent quote against the state rules, read the rules, and draft an open deed for your own listing. The tenant approves in the app; the sandbox moves no real money.';

    protected array $tools = [
        CheckRentQuote::class, DraftLetting::class, GetLettingStatus::class, ListMyLettings::class, ListStateRulePacks::class, VerifyLedger::class,
    ];

    protected function boot(): void
    {
        $this->resources = [
            new DealRulesResource(null, (array) config('escrow.sample'), 'maigida://deal-rules'),
        ];
    }
}

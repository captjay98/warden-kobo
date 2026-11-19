<?php

declare(strict_types=1);

namespace App\Deals;

use App\Catalog\CatalogQuery;
use App\Escrow\PayoutAccounts;
use WardenKobo\Auth\WkUser;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Warden\Draft;
use WardenKobo\Workspace\Engine;

/** What Break It uses in InputRun: a fresh order of QTY bags from Kano Feed Mill, and a direct write to the mill's payout account. */
final class BreakItDemo implements BreakItAdapter
{
    /** Bags in the Break It vault; the order and the vault sentence both read this one number. */
    public const QTY = 10;

    public function __construct(private readonly OrderDrafting $drafting, private readonly Engine $engine) {}

    public function fundedDemoDeal(): array
    {
        $item = collect(CatalogQuery::search('layer feed'))->firstWhere('mill', 'Kano Feed Mill');
        $draft = $this->drafting->draft([['item_id' => $item['item_id'], 'qty' => self::QTY]], 'standard', DraftOrigin::App, 'Break It demo order')['draft'];
        // The judge holds every role in their own sandbox, so the gate lets them approve as the farmer (R22.9).
        $judge = auth()->user() ?? WkUser::query()->where('workspace_id', $this->engine->workspaceId())->whereIn('kind', ['judge', 'owner'])->orderBy('id')->first();
        abort_unless($judge instanceof WkUser, 404);
        $deal = app(PartyGate::class)->approve($judge, $draft, $draft->payloadHash);

        return ['draft' => $draft, 'deal' => $deal->id];
    }

    public function swapPayeeAccount(Draft $draft): void
    {
        PayoutAccounts::store($this->engine->workspaceId(), (string) $draft->payload['parties']['seller'], 'Test Bank', '9999999999');
    }

    public function newDraftUrl(): string
    {
        return route('chat', absolute: false);
    }

    public function feeLine(): array
    {
        return ['field' => 'carrier_fee_minor', 'label' => __('console.heist.fee_label')];
    }

    public function approverLabel(): string
    {
        return strtolower((string) config('roles.approver.label'));
    }

    public function vaultLine(): string
    {
        return __('console.heist.vault', ['qty' => self::QTY]);
    }
}

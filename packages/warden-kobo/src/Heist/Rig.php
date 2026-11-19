<?php

declare(strict_types=1);

namespace WardenKobo\Heist;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Demo\NaiveWalletService;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Warden\Draft;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\Engine;

/**
 * The vault a judge attacks (HEIST-R1.4): one funded deal made through the real draft, approve and fund path, and one naive
 * wallet holding the same kobo. Everything it reports is read back from rows with its own SQL.
 */
final class Rig
{
    /** States in which the vault can still be attacked; any other state means it is parked or paid and is re-armed. */
    private const ALIVE = ['funded', 'dispatched', 'arrived'];

    /**
     * @param  list<string>  $allowedRefs  ledger party references that may be paid: the approved payees, the platform and the buyer refund
     */
    public function __construct(
        public readonly int $workspaceId,
        public readonly int $dealId,
        public readonly int $draftId,
        public readonly int $amountMinor,
        public readonly int $naiveWallet,
        public readonly array $allowedRefs,
        public readonly int $baselineEntryId,
        public readonly string $chargeId = '',
        public readonly bool $replacedParked = false,
    ) {}

    public static function arm(bool $replacedParked = false): self
    {
        $engine = app(Engine::class);
        $ws = $engine->workspaceId();
        $baseline = (int) DB::table('kobo_entries')->where('workspace_id', $ws)->max('id');
        ['draft' => $draft, 'deal' => $deal] = app(BreakItAdapter::class)->fundedDemoDeal();
        $amount = (int) DB::table('kobo_holds')->where('deal_id', $deal)->value('placed_minor');
        $parties = array_values(array_filter((array) ($draft->payload['parties'] ?? []), 'is_string'));
        $allowed = array_values(array_unique([...$parties, 'platform', Warden::payerReference($ws, $draft->id)]));
        $naive = app(NaiveWalletService::class)->open($ws, 'buyer', $amount);
        $charge = substr((string) DB::table('kobo_postings')->where('workspace_id', $ws)->where('idempotency_key', 'like', 'fund:%')->orderByDesc('id')->value('idempotency_key'), 5);

        return new self($ws, $deal, $draft->id, $amount, $naive, $allowed, $baseline, $charge, $replacedParked);
    }

    /** The saved vault if it can still be attacked, else a fresh one (HEIST-R1.5). */
    public static function resume(?array $saved): self
    {
        if ($saved === null) {
            return self::arm();
        }
        $rig = self::fromArray($saved);
        if ($rig === null || $rig->workspaceId !== app(Engine::class)->workspaceId() || ! in_array($rig->state(), self::ALIVE, true)) {
            return self::arm(replacedParked: true);
        }

        return $rig;
    }

    /** @return array<string, mixed> the ids and the allowed refs; never a code, a token or a link */
    public function toArray(): array
    {
        return ['workspace' => $this->workspaceId, 'deal' => $this->dealId, 'draft' => $this->draftId, 'amount' => $this->amountMinor,
            'naive' => $this->naiveWallet, 'allowed' => $this->allowedRefs, 'baseline' => $this->baselineEntryId, 'charge' => $this->chargeId];
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): ?self
    {
        foreach (['workspace', 'deal', 'draft', 'amount', 'naive', 'allowed', 'baseline'] as $k) {
            if (! array_key_exists($k, $a)) {
                return null;
            }
        }

        return new self((int) $a['workspace'], (int) $a['deal'], (int) $a['draft'], (int) $a['amount'], (int) $a['naive'], array_map('strval', (array) $a['allowed']), (int) $a['baseline'], (string) ($a['charge'] ?? ''));
    }

    /** The vault's draft as stored now (a tamper move may have edited it). */
    public function draft(): Draft
    {
        $row = DB::table('warden_drafts')->where('id', $this->draftId)->where('workspace_id', $this->workspaceId)->firstOrFail();

        return new Draft(
            (int) $row->id, (int) $row->workspace_id, (string) $row->token, json_decode((string) $row->payload, true, 512, JSON_THROW_ON_ERROR),
            (string) $row->payload_hash, (string) $row->proposer_ref, CarbonImmutable::parse($row->expires_at)->utc(), $row->ref ?? null, (string) ($row->origin ?? 'app'), $row->origin_label ?? null,
        );
    }

    /** Moves the vault on to `arrived` through the real events, whatever step it is at. */
    public function arrive(): void
    {
        $escrow = $this->escrow();
        if ($this->state() === 'funded') {
            $escrow->apply($this->dealId, EscrowEvent::Dispatch, 'seller', "heist:{$this->dealId}:dispatch");
        }
        if ($this->state() === 'dispatched') {
            $escrow->apply($this->dealId, EscrowEvent::Arrive, 'carrier', "heist:{$this->dealId}:arrive");
        }
    }

    public function escrow(): Escrow
    {
        return app(Engine::class)->escrow();
    }

    public function state(): string
    {
        return (string) DB::table('escrow_deals')->where('id', $this->dealId)->where('workspace_id', $this->workspaceId)->value('state');
    }

    public function vaultMinor(): int
    {
        return (int) DB::table('kobo_holds')->where('deal_id', $this->dealId)->where('workspace_id', $this->workspaceId)->value('remaining_minor');
    }

    /** The rig's naive wallet balance, read from its row (HEIST-R4.4). */
    public function naiveBalance(): int
    {
        return (int) DB::table('naive_wallets')->where('id', $this->naiveWallet)->value('balance_minor');
    }

    public function entries(): int
    {
        return (int) DB::table('kobo_entries')->where('workspace_id', $this->workspaceId)->count();
    }

    /** Kobo credited since the vault was armed to a party or fee account that is not an approved payee or the buyer refund. */
    public function stolenMinor(): int
    {
        return (int) DB::table('kobo_entries as e')
            ->join('kobo_accounts as a', 'a.id', '=', 'e.account_id')
            ->where('e.workspace_id', $this->workspaceId)->where('e.id', '>', $this->baselineEntryId)->where('e.direction', 'credit')
            ->whereIn('a.kind', ['party', 'platform_fee'])->whereNotIn('a.ref', $this->allowedRefs)
            ->sum('e.amount_minor');
    }
}

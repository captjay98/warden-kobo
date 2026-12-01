<?php

declare(strict_types=1);

namespace App\Services\Lettings;

use App\Models\Letting;
use App\Models\MediaUpload;
use App\Services\Disputes\DisputeEvidence;
use App\Services\Media\MediaUrls;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Queries\DealEvents;

/**
 * The extra blocks of the web letting detail: a plain-words timeline, the part payments and the evidence list. The timeline
 * reads the deal's own events through the package's public `DealEvents` reader and adds the app's own milestones (drafted,
 * landlord locked, transfers received, window extended). Event `meta`, codes, hashes, media keys and URLs never leave here.
 */
final class LettingDetail
{
    /** What each escrow event says in plain words. An event with no sentence here is shown by its key, spelled out. */
    private const LABELS = [
        'approve' => 'Rent paid into the hold',
        'dispatch' => 'Landlord marked the flat ready',
        'arrive' => 'Keys ready for the tenant',
        'release' => 'Tenant code accepted, rent released to the landlord',
        'reject_no_return' => 'Reject code entered, rent returned to the tenant',
        'reject_parcel' => 'Tenant rejected the keys',
        'dispute' => 'Dispute opened',
        'resolve' => 'Dispute resolved by the resolver',
        'cancel' => 'Letting cancelled',
        'reject_draft' => 'Deed declined',
        'draft_expired' => 'Deed ran out of time',
        'dispatch_expired' => 'Time to mark the flat ready ran out',
        'pickup_expired' => 'Key test window ran out, rent released',
        'payment_blocked' => 'A payment was held back',
    ];

    /** The package's neutral roles mapped to this app's parties. */
    private const ACTORS = ['buyer' => 'tenant', 'approver' => 'tenant', 'seller' => 'landlord', 'carrier' => 'agent', 'proposer' => 'agent', 'resolver' => 'resolver'];

    /** @return list<array{at: string, actor_name: string, actor_role: string, event_key: string, label: string}> oldest first */
    public function timeline(Letting $letting): array
    {
        $names = WkUser::query()->whereIn('id', array_filter([(int) $letting->tenant_user_id, (int) $letting->landlord_user_id, $letting->agent_user_id === null ? null : (int) $letting->agent_user_id]))->pluck('name', 'id');
        $who = fn (string $role): array => match ($role) {
            'tenant' => [(string) ($names[(int) $letting->tenant_user_id] ?? 'Tenant'), 'tenant'],
            'landlord' => [(string) ($names[(int) $letting->landlord_user_id] ?? 'Landlord'), 'landlord'],
            'agent' => [(string) ($names[(int) ($letting->agent_user_id ?? 0)] ?? 'Agent'), 'agent'],
            'resolver' => ['MaiGida Dispute Resolver', 'resolver'],
            default => ['MaiGida', 'system'],
        };
        $row = function (mixed $at, string $role, string $key, string $label) use ($who): array {
            [$name, $actor] = $who($role);

            return ['at' => $this->lagos($at), 'actor_name' => $name, 'actor_role' => $actor, 'event_key' => $key, 'label' => $label];
        };

        // Raw column strings keep their UTC offset; the Eloquent date cast reads them as local time and would shift the hour.
        $rows = [$row(DB::table('lettings')->where('id', $letting->id)->value('created_at'), 'landlord', 'letting_drafted', 'Letting drafted')];
        $locked = DB::table('landlord_approvals')->where('letting_id', $letting->id)->value('approved_at');
        if ($locked !== null) {
            $rows[] = $row($locked, 'landlord', 'landlord_locked', 'Landlord locked the deed and the payout bank');
        }
        foreach ($this->receipts($letting) as $receipt) {
            $rows[] = $row($receipt->created_at, 'system', 'transfer_received', NairaFormatter::format(Money::kobo((int) $receipt->amount_minor)).' received by bank transfer');
        }
        if ($letting->pickup_extended_at !== null) {
            $rows[] = $row($letting->pickup_extended_at, 'tenant', 'window_extended', 'Tenant asked for 48 more hours');
        }
        $f10 = DB::table('lettings')->where('id', $letting->id)->first(['window_auto_extended_at', 'tenant_keys_received_at', 'arrival_media_at', 'arrival_media_kind']);
        if ($f10->window_auto_extended_at !== null) {
            $rows[] = $row($f10->window_auto_extended_at, 'system', 'window_auto_extended', 'No response from the tenant: the window was extended once');
        }
        if ($f10->tenant_keys_received_at !== null) {
            $rows[] = $row($f10->tenant_keys_received_at, 'tenant', 'keys_received', 'Tenant confirmed the keys were handed over');
        }
        if ($f10->arrival_media_at !== null) {
            $rows[] = $row($f10->arrival_media_at, 'agent', 'arrival_evidence', 'Keys confirmed with a '.($f10->arrival_media_kind === 'video' ? 'video' : 'photo'));
        }
        if ($letting->deal_id !== null) {
            // Funding is posted by the approval gate and writes no escrow event, so the deal's own start stands in for it.
            $rows[] = $row(DB::table('escrow_deals')->where('id', (int) $letting->deal_id)->value('created_at'), 'tenant', 'funded', self::LABELS['approve']);
            foreach (DealEvents::forDeal((int) $letting->workspace_id, (int) $letting->deal_id) as $event) {
                $rows[] = $row($event['at'], self::ACTORS[$event['actor']] ?? 'system', $event['event'], self::LABELS[$event['event']] ?? ucfirst(str_replace('_', ' ', $event['event'])));
            }
        }
        // A message in the dispute thread is a milestone, never its text; the actor is the author's role.
        foreach (DB::table('disputes_messages')->where('letting_id', $letting->id)->orderBy('id')->get(['id', 'author_role', 'created_at']) as $message) {
            $files = DB::table('message_attachments')->where('message_id', $message->id)->count();
            $rows[] = $row($message->created_at, (string) $message->author_role, 'dispute_message', $files === 0 ? 'Message posted in the dispute' : sprintf('Message posted in the dispute, with %d %s', $files, $files === 1 ? 'file' : 'files'));
        }
        // Oldest first; the sort is stable, so events in the same second keep the order they were collected in.
        usort($rows, fn (array $a, array $b): int => strcmp($a['at'], $b['at']));

        return $rows;
    }

    /**
     * Every transfer that landed on the letting's account. The sending bank's last four digits belong to the tenant who sent it:
     * the landlord, agent and resolver get null. `matched` is true while the money counts toward the hold (waiting or applied).
     *
     * @return list<array{at: string, amount_minor: int, amount_display: string, source_bank_last4: string|null, matched: bool}>
     */
    public function partPayments(Letting $letting, WkUser $viewer): array
    {
        $own = (int) $viewer->id === (int) $letting->tenant_user_id;

        return array_map(fn (object $r): array => [
            'at' => $this->lagos($r->created_at),
            'amount_minor' => (int) $r->amount_minor,
            'amount_display' => NairaFormatter::format(Money::kobo((int) $r->amount_minor)),
            'source_bank_last4' => $own ? $r->source_bank_last4 : null,
            'matched' => in_array($r->outcome, ['pending', 'applied'], true),
        ], $this->receipts($letting));
    }

    /**
     * What was attached to the dispute: its kind, a neutral label and when. The media key stays server-side: a file is
     * only ever served through the authorised media endpoint.
     *
     * @return list<array{kind: string, label: string, at: string}>
     */
    public function evidence(Letting $letting, DisputeEvidence $store): array
    {
        $manifest = $store->for($letting);
        if ($manifest === []) {
            return [];
        }
        $at = $this->lagos(CarbonImmutable::createFromTimestamp(Storage::disk(DisputeEvidence::disk())->lastModified($store->path($letting)))->toIso8601String());
        $seen = [];

        return array_map(function (array $item) use (&$seen, $at): array {
            $seen[$item['type']] = ($seen[$item['type']] ?? 0) + 1;

            return ['kind' => $item['type'], 'label' => ucfirst($item['type']).' '.$seen[$item['type']], 'at' => $at];
        }, $manifest);
    }

    /**
     * Fix 10: what came with "the keys are here": when the tenant confirmed receiving them and the optional photo or video
     * (kind, purpose, a signed link; never the stored key). Null before arrival.
     *
     * @return array{confirmed_by_tenant_at: string|null, evidence: array{kind: string, purpose: string, url: string, at: string}|null}|null
     */
    public function arrival(Letting $letting, WkUser $viewer): ?array
    {
        if ($letting->keys_ready_at === null) {
            return null;
        }
        $upload = $letting->arrival_media_key === null ? null : MediaUpload::query()->where('key', $letting->arrival_media_key)->first();

        return [
            'confirmed_by_tenant_at' => $letting->tenant_keys_received_at?->toISOString(),
            'evidence' => $upload === null ? null : [
                'kind' => (string) $letting->arrival_media_kind,
                'purpose' => (string) $letting->arrival_media_purpose,
                'url' => app(MediaUrls::class)->for($upload, (int) $viewer->id),
                'at' => $this->lagos($letting->arrival_media_at),
            ],
        ];
    }

    /**
     * Fix 10: about how many months the rent sits in the hold before the tenancy starts: from the day the money is (or is
     * expected to be) held to the tenancy start, rounded to whole months of 30.4375 days, never below 0. Unpaid, that day is
     * the earlier of now plus the payment account's life (config `mai-gida.payments.account_hours`, 24) and the end of the deed
     * (drafted plus `warden-kobo.draft_ttl_hours`, 336). Once funded it is the day the deal began. The client warns with it;
     * nothing is gated.
     */
    public function holdMonthsEstimate(Letting $letting): ?int
    {
        if ($letting->tenancy_start_date === null) {
            return null;
        }
        $tz = (string) config('escrow.rent_windows.timezone', 'Africa/Lagos');
        $now = $letting->memoized('now', fn () => Clocks::forWorkspace((int) $letting->workspace_id)->now());        $heldFrom = $letting->deal_id !== null
            ? CarbonImmutable::parse((string) $letting->memoized('deal_row', fn () => DB::table('escrow_deals')->where('id', (int) $letting->deal_id)->first())?->created_at)
            : $now->addHours((int) config('mai-gida.payments.account_hours', 24))
                ->min(CarbonImmutable::parse((string) $letting->memoized('created_raw', fn () => DB::table('lettings')->where('id', $letting->id)->value('created_at')))->addHours((int) config('warden-kobo.draft_ttl_hours', 336)));
        $start = CarbonImmutable::parse($letting->tenancy_start_date->toDateString(), $tz)->startOfDay();

        return max(0, (int) round(($start->getTimestamp() - $heldFrom->getTimestamp()) / 86400 / 30.4375));
    }

    /** @return list<object{created_at: string, amount_minor: int|string, outcome: string, source_bank_last4: string|null}> raw rows, so `created_at` keeps its offset */
    private function receipts(Letting $letting): array
    {
        return DB::table('transfer_receipts')->where('letting_id', $letting->id)->orderBy('id')->get()->all();
    }

    private function lagos(mixed $at): string
    {
        $moment = $at instanceof \DateTimeInterface ? CarbonImmutable::instance($at) : CarbonImmutable::parse((string) $at);

        return $moment->setTimezone((string) config('escrow.rent_windows.timezone', 'Africa/Lagos'))->toIso8601String();
    }
}

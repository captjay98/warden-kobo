<?php

declare(strict_types=1);

namespace App\Services\Handover;

use App\Models\Letting;
use App\Services\Lettings\LettingRefusedException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Escrow\SimulatedSmsGateway;
use WardenKobo\Inbox\Notifier;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;

/**
 * Realism R-07: the rent handover windows (config `escrow.rent_windows`).
 *
 * The package starts each deadline from the moment the deal enters a state; a letting counts from the tenancy start.
 * This service only pushes the package's running deadline later through `Escrow::moveDeadline` (never earlier, never
 * another kind): the sweeper still decides what happens when it runs out. Notices go through the Notifier: in-app only,
 * the SMS is simulated.
 */
final class RentWindowService
{
    /** After funding: the landlord has until seven days after the tenancy start to mark the flat ready. */
    public function alignDispatch(Letting $letting): void
    {
        $target = $this->startOf($letting)->addDays((int) config('escrow.rent_windows.dispatch_days_after_start', 7));
        $this->moveTo($letting, 'dispatch', $target);
    }

    /**
     * After keys ready: the arrival notice is in the tenant's in-app inbox at once, which starts the package's pickup
     * clock; it then runs five days from keys ready, never ending before five days after the tenancy start.
     */
    public function alignPickup(Letting $letting): void
    {
        $workspaceId = (int) $letting->workspace_id;
        $clock = Clocks::forWorkspace($workspaceId);
        (new SimulatedSmsGateway($workspaceId, $clock))->deliverForUser((int) $letting->tenant_user_id);

        $days = (int) config('escrow.rent_windows.pickup_days', 5);
        $target = $clock->now()->addDays($days)->max($this->startOf($letting)->addDays($days));
        $this->moveTo($letting, 'pickup', $target);
    }

    /** The tenant's one extra 48 hours before the rent is paid out on silence. */
    public function extendPickup(WkUser $tenant, Letting $letting): void
    {
        if ((int) $tenant->id !== (int) $letting->tenant_user_id) {
            throw new AccessDeniedHttpException('Only the tenant can ask for more time.');
        }

        DB::transaction(function () use ($letting): void {
            $locked = Letting::query()->whereKey($letting->id)->lockForUpdate()->firstOrFail();
            $deal = $this->deal($locked);
            if ($deal === null || $deal->deadline_kind !== 'pickup' || $deal->deadline_at === null) {
                throw new LettingRefusedException('window', [['code' => 'no_pickup_window', 'message' => 'There is no key test window to extend yet.']]);
            }
            if ($locked->pickup_extended_at !== null) {
                throw new LettingRefusedException('window', [['code' => 'already_extended', 'message' => 'You have already used your extra 48 hours.']]);
            }
            $hours = (int) config('escrow.rent_windows.extend_hours', 48);
            $this->escrow($locked)->moveDeadline((int) $deal->id, 'pickup', CarbonImmutable::parse((string) $deal->deadline_at)->addHours($hours));
            $locked->forceFill(['pickup_extended_at' => Clocks::forWorkspace((int) $locked->workspace_id)->now()])->save();
        });
        $letting->refresh();
    }

    /**
     * The running window for the screen: kind, when it started and ends (local time), and whether the tenant may
     * still extend it. Null when no window runs.
     *
     * `label_en` is the end in one sentence ("Pick up by Sun 29 Nov, 8:13 pm (Lagos time)"; the year only when it is not this year).
     *
     * @return array{kind: string, starts_at: string, ends_at: string, label_en: string, can_extend: bool, extended: bool, extended_once: bool}|null
     */
    public function status(Letting $letting): ?array
    {
        $deal = $this->deal($letting);
        if ($deal === null || $deal->deadline_at === null || ! in_array($deal->deadline_kind, ['dispatch', 'pickup'], true)) {
            return null;
        }
        $tz = (string) config('escrow.rent_windows.timezone', 'Africa/Lagos');
        $isPickup = $deal->deadline_kind === 'pickup';
        $end = CarbonImmutable::parse((string) $deal->deadline_at)->setTimezone($tz);
        $when = $end->format($end->year === Clocks::forWorkspace((int) $letting->workspace_id)->now()->setTimezone($tz)->year ? 'D j M, g:i a' : 'D j M Y, g:i a');

        return [
            'kind' => (string) $deal->deadline_kind,
            'label_en' => ($isPickup ? 'Pick up by ' : 'Landlord to mark the flat ready by ').$when.' (Lagos time)',
            'starts_at' => $this->windowStart($letting, $deal)->setTimezone($tz)->toIso8601String(),
            'ends_at' => CarbonImmutable::parse((string) $deal->deadline_at)->setTimezone($tz)->toIso8601String(),
            'can_extend' => $isPickup && $letting->pickup_extended_at === null,
            'extended' => $isPickup && $letting->pickup_extended_at !== null,
            // Same fact as `extended`, named for the web detail ("you have used your extra 48 hours").
            'extended_once' => $isPickup && $letting->pickup_extended_at !== null,
        ];
    }

    /** Send each reminder percentage of each running window once; returns how many notices went out. */
    public function sendReminders(): int
    {
        $sent = 0;
        $lettings = Letting::query()->whereNotNull('deal_id')
            ->whereIn('deal_id', DB::table('escrow_deals')->whereIn('state', ['funded', 'arrived'])->whereNotNull('deadline_at')->select('id'))
            ->orderBy('id')->get();
        foreach ($lettings as $letting) {
            $sent += $this->remind($letting);
        }

        return $sent;
    }

    private function remind(Letting $letting): int
    {
        $deal = $this->deal($letting);
        if ($deal === null || $deal->deadline_at === null || ! in_array($deal->deadline_kind, ['dispatch', 'pickup'], true)) {
            return 0;
        }
        $now = Clocks::forWorkspace((int) $letting->workspace_id)->now();
        $start = $this->windowStart($letting, $deal);
        $end = CarbonImmutable::parse((string) $deal->deadline_at);
        $length = $end->getTimestamp() - $start->getTimestamp();
        if ($length <= 0 || ! $now->lessThan($end)) {
            return 0;
        }
        $elapsedPercent = intdiv(100 * ($now->getTimestamp() - $start->getTimestamp()), $length);
        $due = array_values(array_filter((array) config('escrow.rent_windows.reminder_percents', [50, 80, 95]), fn ($p): bool => $elapsedPercent >= (int) $p));
        if ($due === []) {
            return 0;
        }

        // A run that missed a point records it without a second notice: only the latest point is told.
        $new = 0;
        foreach ($due as $percent) {
            $new += DB::table('window_reminders')->insertOrIgnore([
                'letting_id' => $letting->id, 'kind' => (string) $deal->deadline_kind, 'percent' => (int) $percent, 'created_at' => $now->toIso8601String(),
            ]);
        }
        // Fix 10: at the last reminder point a tenant who has not looked at the letting since arrival gets the window
        // extended once. It runs whether or not this point is new, so switching the config on later still applies.
        if ($deal->deadline_kind === 'pickup' && $elapsedPercent >= max(array_map('intval', (array) config('escrow.rent_windows.reminder_percents', [50, 80, 95]))) && $this->extendSilent($letting, $deal, $now, $end)) {
            return 1;
        }
        if ($new === 0) {
            return 0;
        }

        $tz = (string) config('escrow.rent_windows.timezone', 'Africa/Lagos');
        $params = [
            'place' => (string) $letting->ref,
            'ends' => $end->setTimezone($tz)->format('j M Y, g:i A'),
            'amount' => NairaFormatter::format(Money::kobo((int) $letting->total_hold_minor)),
        ];
        $isPickup = $deal->deadline_kind === 'pickup';
        $recipient = WkUser::query()->find((int) ($isPickup ? $letting->tenant_user_id : $letting->landlord_user_id));
        if ($recipient === null) {
            return 0;
        }
        $key = $isPickup ? ($letting->pickup_extended_at === null ? 'window_pickup' : 'window_pickup_extended') : 'window_dispatch';
        (new Notifier)->to($recipient, 'window', $key, $params, (int) $deal->id, 'member');

        return 1;
    }

    /**
     * Fix 10: move a running pickup deadline later by `silent_extend_hours`, once (`silent_extend_max`), for a tenant who
     * never opened the letting, the codes or the arrival notice. Only `Escrow::moveDeadline` (later, same kind) is used.
     */
    private function extendSilent(Letting $letting, object $deal, CarbonImmutable $now, CarbonImmutable $end): bool
    {
        $hours = (int) config('escrow.rent_windows.silent_extend_hours', 72);
        $max = (int) config('escrow.rent_windows.silent_extend_max', 1);

        return DB::transaction(function () use ($letting, $deal, $now, $end, $hours, $max): bool {
            $locked = Letting::query()->whereKey($letting->id)->lockForUpdate()->firstOrFail();
            if ($hours <= 0 || (int) $locked->window_auto_extensions >= $max || $locked->tenant_seen_at !== null) {
                return false;
            }
            $this->escrow($locked)->moveDeadline((int) $deal->id, 'pickup', $end->addHours($hours));
            $locked->forceFill(['window_auto_extended_at' => $now, 'window_auto_extensions' => (int) $locked->window_auto_extensions + 1])->save();

            $params = [
                'place' => (string) $locked->ref,
                'ends' => $end->addHours($hours)->setTimezone((string) config('escrow.rent_windows.timezone', 'Africa/Lagos'))->format('j M Y, g:i A'),
            ];
            $notifier = new Notifier;
            foreach ([[(int) $locked->tenant_user_id, 'window_auto_extended'], [(int) ($locked->agent_user_id ?? 0), 'window_auto_extended_carrier']] as [$id, $key]) {
                $user = $id > 0 ? WkUser::query()->find($id) : null;
                if ($user !== null) {
                    $notifier->to($user, 'window', $key, $params, (int) $deal->id, 'member');
                }
            }

            return true;
        });
    }

    private function windowStart(Letting $letting, object $deal): CarbonImmutable
    {
        return $deal->deadline_kind === 'pickup' && $letting->keys_ready_at !== null
            ? CarbonImmutable::parse((string) $letting->keys_ready_at)
            : CarbonImmutable::parse((string) $deal->created_at);
    }

    private function moveTo(Letting $letting, string $kind, CarbonImmutable $target): void
    {
        $deal = $this->deal($letting);
        if ($deal === null || $deal->deadline_kind !== $kind || $deal->deadline_at === null) {
            return;
        }
        if ($target->greaterThan(CarbonImmutable::parse((string) $deal->deadline_at))) {
            $this->escrow($letting)->moveDeadline((int) $deal->id, $kind, $target);
        }
    }

    /** Midnight at the start of the tenancy start date, local time. */
    private function startOf(Letting $letting): CarbonImmutable
    {
        return CarbonImmutable::parse((string) $letting->tenancy_start_date?->toDateString(), (string) config('escrow.rent_windows.timezone', 'Africa/Lagos'));
    }

    private function deal(Letting $letting): ?object
    {
        return $letting->deal_id === null ? null : $letting->memoized('deal_row', fn (): ?object => DB::table('escrow_deals')->where('id', (int) $letting->deal_id)->first());
    }

    private function escrow(Letting $letting): Escrow
    {
        $workspaceId = (int) $letting->workspace_id;

        return new Escrow($workspaceId, Clocks::forWorkspace($workspaceId));
    }
}

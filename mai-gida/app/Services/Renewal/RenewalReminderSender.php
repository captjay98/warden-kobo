<?php

declare(strict_types=1);

namespace App\Services\Renewal;

use App\Models\Letting;
use App\Models\Listing;
use App\Models\MemberSetting;
use App\Models\RenewalReminder;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Inbox\Notifier;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;

/**
 * MG-R7.5: delivers the Year-2 direct renewal reminder to the tenant's in-app inbox once `remind_on_date` has arrived on
 * the workspace clock. The notice is a simulated SMS row written through the package `Notifier` (no real message is
 * sent), and it never carries a secret or a link. A member who switched the renewal alert off keeps the reminder
 * `scheduled`: it goes out if they switch it back on. A reminder moves `scheduled` -> `sent` under a row lock, so two
 * sweeps at once still send one notice.
 *
 * shortcut: a reminder still `scheduled` after the tenancy has ended is sent anyway; add a cut-off if the product wants one.
 */
final class RenewalReminderSender
{
    public function __construct(private readonly Notifier $notifier) {}

    /**
     * @param  int|null  $tenantUserId  only this tenant's reminders (the inbox read), or every tenant's (the daily command)
     * @return int how many notices were sent now
     */
    public function sendDue(?int $tenantUserId = null): int
    {
        $sent = 0;
        $candidates = RenewalReminder::query()->where('status', 'scheduled')
            ->when($tenantUserId !== null, fn ($q) => $q->where('tenant_user_id', $tenantUserId))
            ->orderBy('id')->get(['id', 'workspace_id', 'tenant_user_id', 'remind_on_date']);

        foreach ($candidates as $candidate) {
            $today = Clocks::forWorkspace((int) $candidate->workspace_id)->now()->toDateString();
            if ($candidate->remind_on_date->toDateString() > $today) {
                continue;
            }
            if (! MemberSetting::forUser((int) $candidate->tenant_user_id)['renewal_reminder']) {
                continue;
            }

            $sent += DB::transaction(fn (): int => $this->send((int) $candidate->id));
        }

        return $sent;
    }

    private function send(int $reminderId): int
    {
        $reminder = RenewalReminder::query()->whereKey($reminderId)->lockForUpdate()->first();
        $tenant = $reminder === null ? null : WkUser::query()->find((int) $reminder->tenant_user_id);
        $letting = $reminder === null ? null : Letting::query()->find((int) $reminder->letting_id);
        if ($reminder === null || $reminder->status !== 'scheduled' || $tenant === null || $letting === null) {
            return 0;
        }

        $listing = Listing::query()->find((int) $letting->listing_id);
        $this->notifier->to($tenant, 'renewal', 'renewal_due', [
            'place' => (string) ($listing?->neighborhood ?: $listing?->city ?: 'your flat'),
            'end' => $letting->tenancy_end_date->toDateString(),
            'rent' => NairaFormatter::format(Money::kobo((int) $reminder->renewal_rent_minor)),
        ], $letting->deal_id === null ? null : (int) $letting->deal_id);

        $reminder->forceFill(['status' => 'sent'])->save();

        return 1;
    }
}

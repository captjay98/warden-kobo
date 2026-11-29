<?php

declare(strict_types=1);

namespace App\Services\Inbox;

use Illuminate\Support\Facades\DB;

/**
 * The bold line above each inbox notice (screen 19): a short title per kind that names the place or the account the notice
 * is about, worked out from the notice's own deal or text. A title never holds a code: the notice text never has one (R24.5).
 */
final class InboxTitles
{
    /**
     * @param  list<object{id: int, kind: string, body: string, delivered_at: string, unread: bool}>  $messages
     * @return list<array<string, mixed>> the same messages as arrays, each with a `title`
     */
    public function present(array $messages): array
    {
        $ids = array_map(fn (object $m): int => $m->id, $messages);
        $places = $ids === [] ? [] : DB::table('sms_messages')
            ->join('lettings', 'lettings.deal_id', '=', 'sms_messages.deal_id')
            ->join('listings', 'listings.id', '=', 'lettings.listing_id')
            ->whereIn('sms_messages.id', $ids)
            ->get(['sms_messages.id as id', 'listings.neighborhood', 'listings.city'])
            ->mapWithKeys(fn ($r): array => [(int) $r->id => (string) ($r->neighborhood ?: $r->city)])->all();

        return array_map(fn (object $m): array => (array) $m + ['title' => $this->title($m, $places[$m->id] ?? null)], $messages);
    }

    private function title(object $m, ?string $place): string
    {
        return match ($m->kind) {
            'arrival' => $place !== null ? "Keys ready at {$place}" : 'Keys ready',
            'locked' => preg_match('/ending (\d{4})/', $m->body, $x) === 1 ? "Landlord locked ••••{$x[1]}" : 'Landlord locked',
            'refunded' => $place !== null ? "{$place} letting refunded" : 'Letting refunded',
            'arrival_ask' => 'Did the keys get handed over?',
            'transfer' => 'Transfer received',
            'window' => $place !== null ? "Time running at {$place}" : 'Time running',
            'refund' => 'Money coming back to you',
            'deadline' => 'A deadline passed',
            'blocked' => 'Payment held back',
            'renewal' => $place !== null ? "Renew {$place} directly" : 'Renew your tenancy',
            'dispute' => 'Dispute update',
            'otp' => 'Verification code',
            'invite' => 'Invite',
            default => 'Notice',
        };
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Agents;

use App\Services\Lettings\LettingRefusedException;
use Illuminate\Support\Facades\DB;

/**
 * What a landlord meant when inviting a carrier: an agent (earns the agency fee) or a caretaker (hands over the keys, never paid
 * a fee). Stored when the invite is sent and carried to acceptance; a link with no row is an agent link. The package's own
 * invite and link rows are not read or written here.
 */
final class CarrierKinds
{
    public const AGENT = 'agent';

    public const CARETAKER = 'caretaker';

    public function record(int $inviteId, int $sellerId, string $kind): void
    {
        DB::table('carrier_kinds')->updateOrInsert(
            ['invite_id' => $inviteId],
            ['seller_user_id' => $sellerId, 'kind' => $kind, 'created_at' => now()->toIso8601String()],
        );
    }

    public function accepted(int $inviteId, int $carrierId): void
    {
        DB::table('carrier_kinds')->where('invite_id', $inviteId)->update(['carrier_user_id' => $carrierId]);
    }

    /** The kind of an invite still waiting. */
    public function ofInvite(int $inviteId): string
    {
        return (string) (DB::table('carrier_kinds')->where('invite_id', $inviteId)->value('kind') ?? self::AGENT);
    }

    /** The kind of the accepted link between a landlord and a carrier (the latest acceptance wins). */
    public function of(int $sellerId, int $carrierId): string
    {
        return (string) (DB::table('carrier_kinds')->where('seller_user_id', $sellerId)->where('carrier_user_id', $carrierId)
            ->orderByDesc('id')->value('kind') ?? self::AGENT);
    }

    /** @throws LettingRefusedException a caretaker is never paid a fee */
    public function assertPayable(int $sellerId, ?int $carrierId, int $agencyFeeMinor): void
    {
        if ($carrierId !== null && $agencyFeeMinor > 0 && $this->of($sellerId, $carrierId) === self::CARETAKER) {
            throw new LettingRefusedException('caretaker_fee', [[
                'code' => 'caretaker_fee',
                'message' => 'A caretaker hands over the keys and is not paid an agency fee. Set the fee to ₦0, or ask the landlord to link this person as their agent.',
            ]]);
        }
    }

    /**
     * The links this carrier has accepted, one per landlord (the latest acceptance wins), for the carrier's own /me.
     * shortcut: reads only links made through an invite that has a kind row; a link made before carrier_kinds existed is absent.
     *
     * @return list<array{landlord_name: string, kind: string}>
     */
    public function linksOf(int $carrierId): array
    {
        $rows = DB::table('carrier_kinds as k')->join('users as u', 'u.id', '=', 'k.seller_user_id')
            ->where('k.carrier_user_id', $carrierId)->orderByDesc('k.id')->get(['k.seller_user_id', 'k.kind', 'u.name']);

        return $rows->unique('seller_user_id')->sortBy('seller_user_id')
            ->map(fn (object $r): array => ['landlord_name' => (string) $r->name, 'kind' => (string) $r->kind])->values()->all();
    }
}

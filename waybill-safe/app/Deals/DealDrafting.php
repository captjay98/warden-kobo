<?php

declare(strict_types=1);

namespace App\Deals;

use App\Escrow\PayoutAccounts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use WardenKobo\Accounts\PayoutAccountStore;
use WardenKobo\Auth\WkUser;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Invites\Invites;
use WardenKobo\Members\MemberLimitException;
use WardenKobo\Members\MemberLimits;
use WardenKobo\Parties\Parties;
use WardenKobo\Parties\PartyRefusedException;
use WardenKobo\Escrow\DealWindows;
use WardenKobo\Escrow\PayoutPlanner;
use WardenKobo\Escrow\PlainWords;
use WardenKobo\Escrow\WindowWords;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Mcp\DraftGateway;
use WardenKobo\Money\InvalidNairaInputException;
use WardenKobo\Money\NairaInput;
use WardenKobo\Warden\Draft;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\Engine;

/**
 * The one way a WaybillSafe deal is drafted (design 10, R20.19): the vendor's form and the vendor's AI (10B) both come
 * here, so the same input always gives the same payload and hash. Naira arrives as text and becomes kobo only through
 * NairaInput; the payload is built by Warden::previewPayload, the same calculation as the stored draft.
 */
final class DealDrafting
{
    public function __construct(private readonly Engine $engine) {}

    /**
     * @param  array{item?: mixed, price_naira?: mixed, carrier_fee_naira?: mixed, origin?: mixed, destination?: mixed}  $input
     * @return array{payload: array<string, mixed>, seller_receives_minor: int}
     *
     * @throws InvalidArgumentException with a message for the vendor
     */
    public function quote(array $input, ?WkUser $member = null): array
    {
        $payload = Warden::previewPayload($this->terms($input, $member));
        $plan = PayoutPlanner::projectDraft($payload, 'release');

        return ['payload' => $payload, 'seller_receives_minor' => array_sum(PlainWords::legsFor($plan, 'seller'))];
    }

    /** @param array<string, mixed> $input */
    public function draft(array $input, DraftOrigin $origin, ?string $originLabel = null, ?int $tokenId = null, ?WkUser $member = null): Draft
    {
        if ($member === null) {
            $payload = $this->quote($input)['payload'];

            return $this->engine->warden()->draft($payload, $payload['parties']['proposer'], $origin, $originLabel, $tokenId);
        }

        // A member's deal (R22, R23): the vendor is proposer and seller, the carrier is one of the vendor's accepted drivers, and the
        // buyer is whoever claims the link (the payload does not name them, so a claim never changes the hash).
        $payload = $this->quote($input, $member)['payload'];
        try {
            $limits = app(MemberLimits::class);
            $limits->assertCanDraft($member);
            $limits->assertCanCreateDeal($member);
        } catch (MemberLimitException) {
            throw new InvalidArgumentException('You have reached the limit of open deals. Finish or cancel one first.');
        }

        return DB::transaction(function () use ($payload, $member, $origin, $originLabel, $tokenId): Draft {
            $draft = $this->engine->warden()->draft($payload, $payload['parties']['proposer'], $origin, $originLabel, $tokenId);
            $this->recordMemberDeal($draft, $payload, $member);

            return $draft;
        });
    }

    /**
     * A member's own AI drafts through the gateway (R29, design 20.12): the same terms, payload and hash as the form, the member
     * as proposer and seller, the member's default accepted driver as carrier (the AI never names one, R29.5), and the buyer link.
     * The open-draft and live-deal limits count per member (R29.4).
     *
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException with a plain-words message for the member
     */
    public function draftViaForMember(DraftGateway $gateway, array $input, DraftOrigin $origin, WkUser $member): Draft
    {
        unset($input['driver']);
        if (app(CarrierLinks::class)->defaultFor($member->id) === null) {
            throw new InvalidArgumentException('You have no accepted driver yet, so I cannot draft this deal. Add a driver by phone in the app and ask them to accept, then try again.');
        }
        $terms = $this->terms($input, $member);
        try {
            $limits = app(MemberLimits::class);
            $limits->assertCanDraft($member);
            $limits->assertCanCreateDeal($member);
        } catch (MemberLimitException) {
            throw new InvalidArgumentException('You have reached the limit of open deals. Finish or cancel one first.');
        }

        return DB::transaction(function () use ($gateway, $terms, $origin, $member): Draft {
            $draft = $gateway->draft($terms, $origin);
            $this->recordMemberDeal($draft, $terms, $member);

            return $draft;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     *
     * @throws InvalidArgumentException
     */
    private function recordMemberDeal(Draft $draft, array $payload, WkUser $member): void
    {
        $parties = app(Parties::class);
        try {
            $parties->add($draft, 'proposer', $member, $member);
            $parties->add($draft, 'seller', $member, $member);
            $parties->add($draft, 'carrier', WkUser::query()->findOrFail((int) substr((string) $payload['parties']['carrier'], 5)), $member);
        } catch (PartyRefusedException $e) {
            throw new InvalidArgumentException($this->partyMessage($e->reason));
        }
        app(Invites::class)->issueBuyerLink($draft, $member);
    }

    /** The same draft through the MCP door's gateway: same terms, same payload, same hash (R20.19). @param array<string, mixed> $input */
    public function draftVia(DraftGateway $gateway, array $input, DraftOrigin $origin): Draft
    {
        return $gateway->draft($this->terms($input), $origin);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function terms(array $input, ?WkUser $member = null): array
    {
        $item = trim((string) preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string) ($input['item'] ?? '')));
        if ($item === '' || mb_strlen($item) > 120) {
            throw new InvalidArgumentException('Say what you are selling in up to 120 characters.');
        }
        $parks = config('parks.list');
        $origin = (string) ($input['origin'] ?? '');
        $destination = (string) ($input['destination'] ?? '');
        if (! isset($parks[$origin], $parks[$destination])) {
            throw new InvalidArgumentException('Choose both motor parks from the list.');
        }
        if ($origin === $destination) {
            throw new InvalidArgumentException('The two motor parks must be different.');
        }
        $price = $this->naira($input['price_naira'] ?? null, 'price');
        $fee = $this->naira($input['carrier_fee_naira'] ?? null, 'driver fee');
        if ($price <= 0 || $fee <= 0) {
            throw new InvalidArgumentException('The price and the driver fee must both be more than ₦0.');
        }

        $windows = $this->windows($input, $origin, $destination);
        if ($member !== null) {
            return $this->memberTerms($member, $input, $item, $origin, $destination, $price, $fee) + ['windows_hours' => $windows];
        }

        $ws = $this->engine->workspaceId();
        $seller = "seller:ws{$ws}";
        $carrier = "carrier:ws{$ws}";

        return [
            'parties' => ['approver' => "buyer:ws{$ws}", 'proposer' => $seller, 'seller' => $seller, 'carrier' => $carrier],
            'locations' => ['origin' => $origin, 'destination' => $destination],
            'item' => ['description' => $item, 'amount_minor' => $price],
            'carrier_fee_minor' => $fee,
            'fee_bps' => (int) config('escrow.fee_bps'),
            'windows_hours' => $windows,
            'payout_accounts' => [
                'seller' => (string) (PayoutAccounts::forParty($ws, $seller)->fingerprint ?? 'none'),
                'carrier' => (string) (PayoutAccounts::forParty($ws, $carrier)->fingerprint ?? 'none'),
            ],
        ];
    }

    /**
     * The vendor's handover and delivery times, or the route's defaults. Only these two steps are sent; previewPayload fills the fixed three
     * and the package refuses a value outside its bounds (deal-deadlines DL-R3).
     *
     * @param  array<string, mixed>  $input
     * @return array{dispatch: int, transit: int}
     */
    private function windows(array $input, string $origin, string $destination): array
    {
        $out = Routes::defaultWindows($origin, $destination);
        foreach (['dispatch' => ['dispatch_hours', 'handover'], 'transit' => ['transit_hours', 'delivery']] as $step => [$field, $word]) {
            if (! array_key_exists($field, $input) || $input[$field] === '' || $input[$field] === null) {
                continue;
            }
            $v = $input[$field];
            $v = is_string($v) && ctype_digit($v) ? (int) $v : $v;
            $b = DealWindows::bounds($step);
            if (! is_int($v) || $v < $b['min'] || $v > $b['max']) {
                throw new InvalidArgumentException("Choose a {$word} time between {$this->hoursInWords($b['min'])} and {$this->hoursInWords($b['max'])}.");
            }
            $out[$step] = $v;
        }

        return $out;
    }

    private function hoursInWords(int $hours): string
    {
        return WindowWords::duration($hours);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function memberTerms(WkUser $member, array $input, string $item, string $origin, string $destination, int $price, int $fee): array
    {
        if (! Gate::forUser($member)->allows('verified-member')) {
            throw new InvalidArgumentException('Verify your phone number before you make a deal.');
        }
        $accounts = app(PayoutAccountStore::class);
        if (! $accounts->has($member->id)) {
            throw new InvalidArgumentException('Save your payout account in your profile before you make a deal, so the buyer\'s money can reach you.');
        }
        $links = app(CarrierLinks::class);
        $wanted = (string) ($input['driver'] ?? '');
        $driverId = $wanted !== '' ? (int) $wanted : $links->defaultFor($member->id);
        if ($driverId === null || $driverId === 0) {
            throw new InvalidArgumentException('Choose one of your drivers. Add a driver by phone first if you have none; they must accept before you can name them.');
        }
        if (! $links->isLinked($member->id, $driverId)) {
            throw new InvalidArgumentException('That driver has not accepted your invite yet, so you cannot name them on a deal.');
        }
        if (! $accounts->has($driverId)) {
            throw new InvalidArgumentException('That driver has not saved a payout account yet.');
        }

        return [
            'parties' => ['approver' => 'party:buyer', 'proposer' => "user:{$member->id}", 'seller' => "user:{$member->id}", 'carrier' => "user:{$driverId}"],
            'locations' => ['origin' => $origin, 'destination' => $destination],
            'item' => ['description' => $item, 'amount_minor' => $price],
            'carrier_fee_minor' => $fee,
            'fee_bps' => (int) config('escrow.fee_bps'),
            'payout_accounts' => ['seller' => $accounts->fingerprintFor($member->id), 'carrier' => $accounts->fingerprintFor($driverId)],
        ];
    }

    private function partyMessage(string $reason): string
    {
        return match ($reason) {
            'no_payout_account' => 'Save your payout account in your profile first.',
            'not_a_linked_carrier' => 'That driver has not accepted your invite yet, so you cannot name them on a deal.',
            'unverified' => 'Verify your phone number before you make a deal.',
            default => 'This deal could not be made. Check the driver and try again.',
        };
    }

    private function naira(mixed $text, string $what): int
    {
        if (! is_string($text)) {
            throw new InvalidArgumentException("Enter the {$what} in naira, for example 150000.");
        }
        try {
            return NairaInput::parse($text);
        } catch (InvalidNairaInputException $e) {
            throw new InvalidArgumentException("The {$what}: {$e->getMessage()}");
        }
    }
}

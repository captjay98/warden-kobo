<?php

declare(strict_types=1);

namespace App\Deals;

use App\Escrow\PayoutAccounts;
use InvalidArgumentException;
use WardenKobo\Escrow\PayoutPlanner;
use WardenKobo\Escrow\PlainWords;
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
    public function quote(array $input): array
    {
        $payload = Warden::previewPayload($this->terms($input));
        $plan = PayoutPlanner::projectDraft($payload, 'release');

        return ['payload' => $payload, 'seller_receives_minor' => array_sum(PlainWords::legsFor($plan, 'seller'))];
    }

    /** @param array<string, mixed> $input */
    public function draft(array $input, DraftOrigin $origin, ?string $originLabel = null, ?int $tokenId = null): Draft
    {
        $payload = $this->quote($input)['payload'];

        return $this->engine->warden()->draft($payload, $payload['parties']['proposer'], $origin, $originLabel, $tokenId);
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
    private function terms(array $input): array
    {
        $item = trim((string) preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string) ($input['item'] ?? '')));
        if ($item === '' || mb_strlen($item) > 120) {
            throw new InvalidArgumentException('Say what you are selling in up to 120 characters.');
        }
        $parks = config('parks');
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

        $ws = $this->engine->workspaceId();
        $seller = "seller:ws{$ws}";
        $carrier = "carrier:ws{$ws}";

        return [
            'parties' => ['approver' => "buyer:ws{$ws}", 'proposer' => $seller, 'seller' => $seller, 'carrier' => $carrier],
            'locations' => ['origin' => $origin, 'destination' => $destination],
            'item' => ['description' => $item, 'amount_minor' => $price],
            'carrier_fee_minor' => $fee,
            'fee_bps' => (int) config('escrow.fee_bps'),
            'payout_accounts' => [
                'seller' => (string) (PayoutAccounts::forParty($ws, $seller)->fingerprint ?? 'none'),
                'carrier' => (string) (PayoutAccounts::forParty($ws, $carrier)->fingerprint ?? 'none'),
            ],
        ];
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

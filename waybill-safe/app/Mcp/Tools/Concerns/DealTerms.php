<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Concerns;

use WardenKobo\Escrow\PlainWords;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Money\NairaFormatter;

/** The money fields shared by quote_deal and draft_deal_link, and the plain-words summary both return. */
trait DealTerms
{
    /** @return array<string, Field> */
    protected function termFields(): array
    {
        return [
            'item' => Field::text('What the vendor is selling, in up to 120 characters.', 120),
            'price_naira' => Field::naira('The item price in naira.'),
            'carrier_fee_naira' => Field::naira('The driver fee in naira.'),
        ];
    }

    /**
     * @param  array<string, mixed>  $input validated input (naira as kobo)
     * @return array<string, string>
     */
    protected function dealInput(array $input): array
    {
        return [
            'item' => (string) $input['item'],
            'price_naira' => self::nairaString((int) $input['price_naira']),
            'carrier_fee_naira' => self::nairaString((int) $input['carrier_fee_naira']),
        ];
    }

    private static function nairaString(int $kobo): string
    {
        return intdiv($kobo, 100).'.'.str_pad((string) ($kobo % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array{payload: array<string, mixed>, seller_receives_minor: int}  $quote
     * @return array<string, string>
     */
    protected function money(array $quote): array
    {
        $buyerPays = NairaFormatter::forRole((int) $quote['payload']['total_minor']);
        $receive = NairaFormatter::forRole($quote['seller_receives_minor']);
        $fee = NairaFormatter::forRole((int) $quote['payload']['platform_fee_minor']);

        return [
            'buyer_pays' => $buyerPays,
            'you_receive' => $receive,
            'platform_fee' => $fee,
            'summary' => "The buyer pays {$buyerPays} into the hold. If the parcel is delivered and released, you receive {$receive} (platform fee {$fee}).",
        ];
    }
}

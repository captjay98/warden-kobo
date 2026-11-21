<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Concerns;

use App\Support\RoleLabel;
use WardenKobo\Escrow\DealWindows;
use WardenKobo\Escrow\WindowWords;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Money\NairaFormatter;

/** The money fields shared by quote_deal and draft_deal_link, and the plain-words summary both return. */
trait DealTerms
{
    /** @return array<string, Field> */
    protected function termFields(): array
    {
        $dispatch = DealWindows::bounds('dispatch');
        $transit = DealWindows::bounds('transit');

        return [
            'item' => Field::text('What the vendor is selling, in up to 120 characters.', 120),
            'price_naira' => Field::naira('The item price in naira.'),
            'carrier_fee_naira' => Field::naira('The driver fee in naira.'),
            'dispatch_hours' => Field::integer('Optional. Hours the vendor has to hand the parcel to the driver. Omit it for the route default.', $dispatch['min'], $dispatch['max'], required: false),
            'transit_hours' => Field::integer('Optional. Hours the parcel has to arrive after the handover. Omit it for the route default.', $transit['min'], $transit['max'], required: false),
        ];
    }

    /**
     * @param  array<string, mixed>  $input validated input (naira as kobo)
     * @return array<string, string>
     */
    protected function dealInput(array $input): array
    {
        $out = [
            'item' => (string) $input['item'],
            'price_naira' => self::nairaString((int) $input['price_naira']),
            'carrier_fee_naira' => self::nairaString((int) $input['carrier_fee_naira']),
        ];
        foreach (['dispatch_hours', 'transit_hours'] as $hours) {
            if (isset($input[$hours])) {
                $out[$hours] = (int) $input[$hours];
            }
        }

        return $out;
    }

    /**
     * The deal's times in plain words.
     *
     * @param  array<string, mixed>  $payload
     * @return list<string>
     */
    protected function windowLines(array $payload): array
    {
        $w = DealWindows::fromPayload($payload) ?? DealWindows::defaults();
        $dest = config('parks.list.'.($payload['locations']['destination'] ?? ''));
        $roles = ['vendor' => RoleLabel::inSentence('seller'), 'driver' => RoleLabel::inSentence('carrier'), 'buyer' => RoleLabel::inSentence('buyer')];

        return [
            __('outcomes.windows.dispatch', $roles + ['duration' => WindowWords::duration($w->hours('dispatch')), 'amount' => NairaFormatter::forRole((int) $payload['total_minor'])]),
            __('outcomes.windows.transit', ['park' => (is_array($dest) ? $dest['short'] : 'the destination').' Park', 'duration' => WindowWords::duration($w->hours('transit'))]),
            __('outcomes.windows.pickup', ['duration' => WindowWords::duration($w->hours('pickup'))]),
        ];
    }

    private static function nairaString(int $kobo): string
    {
        return intdiv($kobo, 100).'.'.str_pad((string) ($kobo % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array{payload: array<string, mixed>, seller_receives_minor: int}  $quote
     * @return array<string, mixed>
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
            'windows' => $this->windowLines($quote['payload']),
            'summary' => "The buyer pays {$buyerPays} into the hold. If the parcel is delivered and released, you receive {$receive} (platform fee {$fee}).",
        ];
    }
}

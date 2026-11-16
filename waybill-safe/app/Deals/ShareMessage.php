<?php

declare(strict_types=1);

namespace App\Deals;

/** The WhatsApp text for a deal link. V2 (the share screen) and the `share_message` tool both build it here. */
final class ShareMessage
{
    /** @return list<string> */
    public static function steps(): array
    {
        return [
            'You pay into a hold. The vendor cannot touch the money yet.',
            'At the destination park, open the carton in front of the driver.',
            'Right item? Give the driver the release code. Wrong or empty? Give the reject code and get your money back.',
        ];
    }

    public static function text(string $link): string
    {
        $steps = self::steps();

        return "Pay safely for your order on WaybillSafe: {$link}\n\n1. {$steps[0]}\n2. {$steps[1]}\n3. {$steps[2]}";
    }

    public static function whatsappUrl(string $link): string
    {
        return 'https://wa.me/?text='.rawurlencode(self::text($link));
    }
}

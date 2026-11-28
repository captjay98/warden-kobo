<?php

declare(strict_types=1);

namespace App\Services\Listings;

use App\Contracts\QuoteParserInterface;
use App\Enums\ListingSource;
use App\Models\Listing;
use App\Services\Quotes\QuoteCheckService;
use App\Services\Verification\VerifiedLandlordSummary;
use WardenKobo\Auth\WkUser;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;

/**
 * The Tier-2 importer (design §5, MG-R3.5/MG-R3.6): pasted Jiji, PropertyPro or WhatsApp
 * listing text runs through the deterministic quote parser, is audited by `QuoteCheckService`,
 * and returns a structured card plus a one-tap WhatsApp invite message with an `/l/{token}`
 * onboarding link.
 */
final class ListingImportService
{
    public function __construct(
        private readonly QuoteParserInterface $parser,
        private readonly QuoteCheckService $checks,
        private readonly VerifiedLandlordSummary $verified,
    ) {}

    /**
     * @param  array<string, mixed>  $input  validated request fields (raw_text, state, source_url)
     * @return array<string, mixed> card, quote_check audit and invite payload
     */
    public function import(WkUser $user, array $input): array
    {
        $rawText = (string) $input['raw_text'];
        $parsed = $this->parser->parse($rawText);

        $audit = $this->checks->check(
            (int) $user->id,
            (int) $user->workspace_id,
            channel: 'app',
            state: $input['state'] ?? null,
            parsed: $parsed,
            rawText: $rawText,
        );

        $rentNaira = (int) ($parsed['rent_naira'] ?? 0);
        $bedrooms = $parsed['bedrooms'] ?? null;
        $listing = isset($input['listing_id']) ? Listing::query()->find((int) $input['listing_id']) : null;
        $neighborhood = $listing?->neighborhood ?? $listing?->city ?? $parsed['neighborhood'] ?? $parsed['city'] ?? 'the flat';
        $place = $listing !== null ? [$listing->neighborhood, $listing->city] : [$parsed['neighborhood'], $parsed['city']];
        $location = implode(', ', array_filter($place, fn ($part): bool => is_string($part) && trim($part) !== ''));

        $token = bin2hex(random_bytes(12));
        $link = rtrim((string) config('app.url'), '/').'/l/'.$token;
        $rentDisplay = NairaFormatter::format(Money::naira($rentNaira));

        $message = sprintf(
            'Hi, I saw your %s flat in %s. Complete a quick MaiGida check so I can lock %s today: %s',
            $bedrooms !== null ? $bedrooms.'-bed' : '',
            $neighborhood,
            $rentDisplay,
            $link,
        );

        return [
            'card' => [
                'title' => mb_substr(trim((string) preg_replace('/\s+/', ' ', $rawText)), 0, 80),
                'source' => ListingSource::Imported->value,
                'source_name' => $this->sourceName($rawText),
                'source_url' => $input['source_url'] ?? null,
                'verdict' => $audit['verdict'],
                'city' => $parsed['city'],
                'neighborhood' => $parsed['neighborhood'],
                'bedrooms' => $bedrooms,
                'rent_display' => $rentDisplay,
                'agency_display' => $parsed['agency_pct'] !== null ? $this->pctDisplay((float) $parsed['agency_pct']) : null,
                'legal_display' => $parsed['legal_pct'] !== null ? $this->pctDisplay((float) $parsed['legal_pct']) : null,
                'caution_display' => isset($parsed['caution_naira']) ? NairaFormatter::format(Money::naira((int) $parsed['caution_naira'])) : null,
            ],
            'quote_check' => $audit,
            'invite' => [
                'token' => $token,
                'url' => $link,
                'message' => $message,
                // The flat in a few words for the picture tag ("2-Bed Flat"); a paste's own card title is the whole pasted text.
                'flat' => $listing !== null ? (string) $listing->title : ($bedrooms !== null ? $bedrooms.'-Bed Flat' : 'Flat'),
                // Where the flat is, for the tag on the picture (screen 08); null when nothing names a place.
                'location' => $location === '' ? null : $location,
                // For a listing: the landlord who owns it and verified it. For a paste: the member sharing it, when they
                // have a verified meter of their own. Null when nobody has, so an invite never claims a check that did not happen.
                'verified' => $listing !== null && $listing->owner_user_id !== null
                    ? $this->verified->for((int) $listing->workspace_id, (int) $listing->owner_user_id, $listing->property_verification_id === null ? null : (int) $listing->property_verification_id, $this->verified->listerRole($listing))
                    : $this->verified->for((int) $user->workspace_id, (int) $user->id),
            ],
        ];
    }

    private function sourceName(string $rawText): string
    {
        $lower = strtolower($rawText);

        return match (true) {
            str_contains($lower, 'jiji') => 'Jiji (pasted)',
            str_contains($lower, 'propertypro') => 'PropertyPro (pasted)',
            default => 'WhatsApp (pasted)',
        };
    }

    private function pctDisplay(float $pct): string
    {
        return rtrim(rtrim((string) $pct, '0'), '.').'%';
    }
}

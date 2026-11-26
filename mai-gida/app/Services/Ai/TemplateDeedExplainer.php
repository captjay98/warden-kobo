<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\Letting;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;

/**
 * The default, zero-cost deed explainer (MG-R9.3c, design §9): fixed sentences with the letting's
 * stored terms substituted, in English, Hausa and Nigerian Pidgin. Deterministic, so the same deed
 * always reads the same and no model call is needed in sandbox or CI.
 */
final class TemplateDeedExplainer implements DeedExplainerInterface
{
    /** @var array<string, list<string>> */
    private const LOCALES = [
        'en' => [
            'MaiGida holds :total until you confirm the keys at the flat — the landlord is not paid before that.',
            'The agent\'s fee is :agency, the legal fee :legal and the caution :caution. Nothing else is added at handover.',
            'If you reject the flat at handover, all :total comes back to you and the agent gets nothing.',
        ],
        'ha' => [
            'MaiGida na rike :total har sai ka tabbatar da maballin gidan — ba a biyan mai gida kafin haka.',
            'Kudin dillali :agency ne, na shari\'a :legal, na amana kuma :caution. Ba a kara wani kudi a wajen mikar maballi.',
            'Idan ka ki gidan a wajen mikar maballi, duk :total zai dawo gare ka, dillalin kuma ba zai sami komai ba.',
        ],
        'pcm' => [
            'MaiGida dey hold :total until you see and collect the keys for the flat — landlord no dey collect before that.',
            'Agent fee na :agency, legal fee na :legal, caution na :caution. Nothing else dey join for handover.',
            'If you reject the flat at handover, the whole :total come back to you and the agent go collect zero.',
        ],
    ];

    public function highlights(Letting $letting, string $locale = 'en'): array
    {
        $key = array_key_exists($locale, self::LOCALES) ? $locale : 'en';
        $terms = [
            ':total' => NairaFormatter::format(Money::kobo((int) $letting->total_hold_minor)),
            ':agency' => NairaFormatter::format(Money::kobo((int) $letting->agency_fee_minor)),
            ':legal' => NairaFormatter::format(Money::kobo((int) $letting->legal_fee_minor)),
            ':caution' => NairaFormatter::format(Money::kobo((int) $letting->caution_minor)),
        ];

        return array_values(array_map(fn (string $line): string => strtr($line, $terms), self::LOCALES[$key]));
    }
}

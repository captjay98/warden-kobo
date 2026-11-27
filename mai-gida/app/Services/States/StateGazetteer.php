<?php

declare(strict_types=1);

namespace App\Services\States;

/**
 * The 36 states and the FCT (realism R-04, R-11): codes are the ISO 3166-2:NG ones the rule packs already use (KD, FC, LA),
 * names are what a person types, and a small gazetteer of well-known cities and areas guesses a state from a pasted quote.
 * shortcut: the area list is a few dozen places a quote is likely to name, not a full LGA gazetteer; a name that sits in
 * more than one state (Sabon Gari, Nasarawa as an area) is left out on purpose, so the guess falls back to the default rule.
 */
final class StateGazetteer
{
    /** @var array<string, string> code => name */
    public const STATES = [
        'AB' => 'Abia', 'AD' => 'Adamawa', 'AK' => 'Akwa Ibom', 'AN' => 'Anambra', 'BA' => 'Bauchi', 'BY' => 'Bayelsa',
        'BE' => 'Benue', 'BO' => 'Borno', 'CR' => 'Cross River', 'DE' => 'Delta', 'EB' => 'Ebonyi', 'ED' => 'Edo',
        'EK' => 'Ekiti', 'EN' => 'Enugu', 'FC' => 'FCT Abuja', 'GO' => 'Gombe', 'IM' => 'Imo', 'JI' => 'Jigawa',
        'KD' => 'Kaduna', 'KN' => 'Kano', 'KT' => 'Katsina', 'KE' => 'Kebbi', 'KO' => 'Kogi', 'KW' => 'Kwara',
        'LA' => 'Lagos', 'NA' => 'Nasarawa', 'NI' => 'Niger', 'OG' => 'Ogun', 'ON' => 'Ondo', 'OS' => 'Osun',
        'OY' => 'Oyo', 'PL' => 'Plateau', 'RI' => 'Rivers', 'SO' => 'Sokoto', 'TA' => 'Taraba', 'YO' => 'Yobe', 'ZA' => 'Zamfara',
    ];

    /** Other names for a state, and cities and areas that sit in exactly one. phrase => code. */
    private const ALIASES = [
        'fct' => 'FC', 'abuja' => 'FC', 'federal capital territory' => 'FC', 'gwarinpa' => 'FC', 'wuse' => 'FC', 'garki' => 'FC',
        'maitama' => 'FC', 'asokoro' => 'FC', 'kubwa' => 'FC', 'lugbe' => 'FC', 'jabi' => 'FC', 'utako' => 'FC', 'gwagwalada' => 'FC',
        'lekki' => 'LA', 'ikeja' => 'LA', 'yaba' => 'LA', 'surulere' => 'LA', 'ajah' => 'LA', 'ikorodu' => 'LA', 'ikoyi' => 'LA',
        'victoria island' => 'LA', 'festac' => 'LA', 'ikota' => 'LA',
        'barnawa' => 'KD', 'zaria' => 'KD', 'narayi' => 'KD', 'ungwan rimi' => 'KD', 'kakuri' => 'KD',
        'bompai' => 'KN', 'tarauni' => 'KN', 'fagge' => 'KN', 'gwale' => 'KN',
        'ibadan' => 'OY', 'port harcourt' => 'RI', 'jos' => 'PL', 'benin city' => 'ED', 'owerri' => 'IM', 'abeokuta' => 'OG',
        'ilorin' => 'KW', 'maiduguri' => 'BO', 'minna' => 'NI', 'lokoja' => 'KO', 'makurdi' => 'BE', 'uyo' => 'AK',
        'calabar' => 'CR', 'asaba' => 'DE', 'warri' => 'DE', 'awka' => 'AN', 'onitsha' => 'AN', 'akure' => 'ON', 'osogbo' => 'OS',
        'yola' => 'AD', 'lafia' => 'NA', 'abakaliki' => 'EB', 'umuahia' => 'AB', 'ado ekiti' => 'EK', 'gusau' => 'ZA',
        'damaturu' => 'YO', 'jalingo' => 'TA', 'birnin kebbi' => 'KE', 'dutse' => 'JI', 'yenagoa' => 'BY',
    ];

    /** The code for what a person typed: a code ("kn"), a name ("Kano", "Kano State", "FCT Abuja") or an alias. Null when unknown. */
    public static function codeFor(string $typed): ?string
    {
        $t = trim(mb_strtolower($typed));
        $t = trim((string) preg_replace('/\s+state$/', '', $t));
        if ($t === '') {
            return null;
        }
        if (isset(self::STATES[strtoupper($t)])) {
            return strtoupper($t);
        }
        foreach (self::STATES as $code => $name) {
            if ($t === mb_strtolower($name)) {
                return $code;
            }
        }

        return self::ALIASES[$t] ?? null;
    }

    /** The state a pasted quote names, by state name, alias or well-known area. Null when none or more than one state is named. */
    public static function guess(string $text): ?string
    {
        $text = ' '.mb_strtolower((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text)).' ';
        $found = [];
        foreach (self::STATES as $code => $name) {
            if (str_contains($text, ' '.mb_strtolower($name).' ')) {
                $found[$code] = true;
            }
        }
        foreach (self::ALIASES as $phrase => $code) {
            if (str_contains($text, ' '.$phrase.' ')) {
                $found[$code] = true;
            }
        }

        return count($found) === 1 ? (string) array_key_first($found) : null;
    }
}

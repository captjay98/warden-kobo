<?php

declare(strict_types=1);

namespace App\Services\Banks;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;
use WardenKobo\Accounts\PayoutAccountStore;

/**
 * The banks a member can be paid into (realism R-01): the live driver reads the Paystack list once a day, the sandbox and
 * any Paystack outage use a fixed list. Callers send a bank CODE; the six old sandbox keys ('gtbank', 'access', ...) still
 * resolve to their codes. Display names are resolved here, on the server, so the app never carries its own bank map.
 */
final class BankDirectory
{
    /** The eight banks the picker shows before "More banks". Order is the order shown. */
    public const POPULAR = ['044', '058', '057', '033', '011', '999992', '50515', '999991'];

    private const CACHE_KEY = 'mai-gida:banks:paystack:v1';

    /**
     * code => [name, type]. Codes are CBN/Paystack bank codes. shortcut: fintech and MFB codes were recalled, not read from
     * the live API, so the sandbox list is fixture data; the live driver never uses these codes, it reads Paystack's own.
     */
    private const FIXED = [
        '044' => ['Access Bank', 'commercial'], '058' => ['GTBank', 'commercial'], '057' => ['Zenith Bank', 'commercial'],
        '033' => ['UBA', 'commercial'], '011' => ['First Bank', 'commercial'],
        '999992' => ['Opay', 'fintech'], '50515' => ['Moniepoint', 'fintech'], '999991' => ['Palmpay', 'fintech'],
        '50211' => ['Kuda', 'fintech'],
        '070' => ['Fidelity Bank', 'commercial'], '214' => ['FCMB', 'commercial'], '232' => ['Sterling Bank', 'commercial'],
        '032' => ['Union Bank', 'commercial'], '035' => ['Wema Bank', 'commercial'], '076' => ['Polaris Bank', 'commercial'],
        '050' => ['Ecobank', 'commercial'], '221' => ['Stanbic IBTC', 'commercial'], '068' => ['Standard Chartered', 'commercial'],
        '082' => ['Keystone Bank', 'commercial'], '030' => ['Heritage Bank', 'commercial'], '215' => ['Unity Bank', 'commercial'],
        '023' => ['Citibank Nigeria', 'commercial'], '101' => ['Providus Bank', 'commercial'], '102' => ['Titan Trust Bank', 'commercial'],
        '103' => ['Globus Bank', 'commercial'], '105' => ['PremiumTrust Bank', 'commercial'], '104' => ['Parallex Bank', 'commercial'],
        '100' => ['Suntrust Bank', 'commercial'], '106' => ['Signature Bank', 'commercial'], '107' => ['Optimus Bank', 'commercial'],
        '301' => ['Jaiz Bank', 'non_interest'], '000026' => ['TAJ Bank', 'non_interest'], '000029' => ['Lotus Bank', 'non_interest'],
        '565' => ['Carbon', 'fintech'], '51318' => ['FairMoney', 'fintech'], '125' => ['Rubies MFB', 'fintech'], '566' => ['VFD MFB', 'fintech'],
        '51310' => ['Sparkle', 'fintech'], '50926' => ['Amju Unique MFB', 'microfinance'], '50823' => ['CEMCS MFB', 'microfinance'],
        '50160' => ['Hasal MFB', 'microfinance'], '50746' => ['Mkobo MFB', 'microfinance'],
    ];

    /** The six old sandbox keys, to their codes. They stay in config so a deployment can still read them. */
    private function legacy(): array
    {
        return (array) config('mai-gida.paystack.bank_codes', []);
    }

    /** The code for what the app sent: a code stays as it is, an old key becomes its code. Null when it is neither. */
    public function codeFor(string $bank): ?string
    {
        $bank = strtolower(trim($bank));
        $legacy = $this->legacy();

        if (isset($legacy[$bank])) {
            return (string) $legacy[$bank];
        }

        return preg_match('/^\d{2,6}$/', $bank) === 1 ? $bank : null;
    }

    /** The display name of a code or old key. An unknown code is shown as "Bank <code>", never as a raw key. */
    public function name(string $bank): string
    {
        $code = $this->codeFor($bank);
        if ($code === null) {
            return $bank;
        }

        return self::FIXED[$code][0] ?? $this->liveName($code) ?? 'Bank '.$code;
    }

    /** @return array{banks: list<array{code: string, name: string, type: string, popular: bool}>, source: string} */
    public function all(): array
    {
        if ((bool) config('mai-gida.verification.live')) {
            $live = $this->live();
            if ($live !== null) {
                return ['banks' => $this->shape($live), 'source' => 'paystack'];
            }

            return ['banks' => $this->shape($this->fixed()), 'source' => 'fallback'];
        }

        return ['banks' => $this->shape($this->fixed()), 'source' => 'sandbox'];
    }

    /** "GTBank ••••6789" for a member's payout account: the package label with the bank code swapped for its name. */
    public function maskedLabel(int $userId): ?string
    {
        $label = app(PayoutAccountStore::class)->maskedLabel($userId);
        if ($label === null || preg_match('/^(.*) (••••\d{4})$/u', $label, $m) !== 1) {
            return $label;
        }

        return $this->name($m[1]).' '.$m[2];
    }

    /** @return list<array{code: string, name: string, type: string}> */
    private function fixed(): array
    {
        $rows = [];
        foreach (self::FIXED as $code => [$name, $type]) {
            $rows[] = ['code' => (string) $code, 'name' => $name, 'type' => $type];
        }

        return $rows;
    }

    /** @return list<array{code: string, name: string, type: string}>|null */
    private function live(): ?array
    {
        $cached = Cache::get(self::CACHE_KEY);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = Http::withToken((string) config('mai-gida.paystack.secret_key'))->timeout(8)->get(
                (string) config('mai-gida.paystack.base_url', 'https://api.paystack.co').'/bank',
                ['country' => 'nigeria', 'perPage' => 200, 'use_cursor' => 'false'],
            );
            if (! $response->successful() || $response->json('status') !== true) {
                return null;
            }
        } catch (Throwable) {
            return null;
        }

        $rows = [];
        foreach ((array) $response->json('data', []) as $bank) {
            if (! is_array($bank) || ($bank['active'] ?? true) === false || ! isset($bank['code'], $bank['name'])) {
                continue;
            }
            $code = (string) $bank['code'];
            $rows[$code] = ['code' => $code, 'name' => (string) $bank['name'], 'type' => self::FIXED[$code][1] ?? 'commercial'];
        }
        $rows = array_values($rows);
        if ($rows === []) {
            return null;
        }

        Cache::put(self::CACHE_KEY, $rows, now()->addDay());

        return $rows;
    }

    private function liveName(string $code): ?string
    {
        if (! (bool) config('mai-gida.verification.live')) {
            return null;
        }
        $cached = Cache::get(self::CACHE_KEY);

        return is_array($cached) ? (collect($cached)->firstWhere('code', $code)['name'] ?? null) : null;
    }

    /**
     * Popular banks first in their set order, then the rest A to Z.
     *
     * @param  list<array{code: string, name: string, type: string}>  $rows
     * @return list<array{code: string, name: string, type: string, popular: bool}>
     */
    private function shape(array $rows): array
    {
        $out = array_map(fn (array $r) => $r + ['popular' => in_array($r['code'], self::POPULAR, true)], $rows);
        usort($out, function (array $a, array $b): int {
            $pa = array_search($a['code'], self::POPULAR, true);
            $pb = array_search($b['code'], self::POPULAR, true);

            return match (true) {
                $pa !== false && $pb !== false => $pa <=> $pb,
                $pa !== false => -1,
                $pb !== false => 1,
                default => strcasecmp($a['name'], $b['name']),
            };
        });

        return $out;
    }
}

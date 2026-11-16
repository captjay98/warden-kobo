<?php

declare(strict_types=1);

namespace WardenKobo\Testing;

/**
 * Pure checks over a server's registered tools (design 19.10c). A tool descriptor is
 * `{name, read_only, destructive, open_world, properties: list<string>}`, read from the built server.
 */
final class RegisteredToolsCheck
{
    public const DENIED_SEGMENTS = [
        'approve', 'execute', 'pay', 'payment', 'release', 'reject', 'dispute', 'resolve', 'dispatch', 'arrive', 'arrival',
        'code', 'codes', 'account', 'payout', 'time', 'clock', 'advance', 'break', 'naive', 'demo',
    ];

    public const DENIED_PROPERTY = '/account|recipient|payee|beneficiary|bank|iban|payout/i';

    /**
     * @param  list<array{name: string, read_only: bool, destructive: bool, open_world: bool, properties: list<string>}>  $tools
     * @param  list<string>  $reviewed
     * @param  list<string>  $allowedProperties  reviewed exceptions to the property-name rule
     * @return list<string> violations; empty when the server is clean
     */
    public static function violations(array $tools, array $reviewed, array $allowedProperties = []): array
    {
        $out = [];
        $names = array_column($tools, 'name');
        sort($names);
        $expected = $reviewed;
        sort($expected);
        if ($names !== $expected) {
            $out[] = 'registered tools differ from the reviewed list: extra ['.implode(', ', array_diff($names, $expected)).'], missing ['.implode(', ', array_diff($expected, $names)).']';
        }

        foreach ($tools as $tool) {
            foreach (explode('_', $tool['name']) as $segment) {
                if (in_array($segment, self::DENIED_SEGMENTS, true)) {
                    $out[] = "tool '{$tool['name']}' has the denied word '{$segment}'";
                }
            }
            $writes = (bool) preg_match('/^(draft|revise|cancel)_/', $tool['name']);
            if ($writes) {
                if ($tool['read_only'] || $tool['destructive'] || $tool['open_world']) {
                    $out[] = "tool '{$tool['name']}' must be read_only=false, destructive=false, open_world=false";
                }
            } elseif (! $tool['read_only']) {
                $out[] = "tool '{$tool['name']}' must be read-only";
            }
            foreach ($tool['properties'] as $property) {
                if (preg_match(self::DENIED_PROPERTY, $property) && ! in_array($property, $allowedProperties, true)) {
                    $out[] = "tool '{$tool['name']}' has a property named like an account or recipient: '{$property}'";
                }
            }
        }

        return $out;
    }
}

<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

/**
 * The five hour windows one deal carries (DL-R1). Hours are plain whole numbers, not money. Reads config and the given
 * values only; it never reads the time.
 */
final class DealWindows
{
    public const STEPS = ['collection', 'dispatch', 'pickup', 'return', 'transit'];

    /** @param array<string, int> $hours */
    private function __construct(private readonly array $hours)
    {
    }

    /** @return array<string, int> */
    public static function defaultHours(): array
    {
        $out = [];
        foreach (self::STEPS as $step) {
            $out[$step] = DeadlineRules::hours($step);
        }

        return $out;
    }

    public static function defaults(): self
    {
        return new self(self::defaultHours());
    }

    /** @return array{min: int, max: int}|null null for a fixed step */
    public static function bounds(string $step): ?array
    {
        $b = config("warden-kobo.deadline_bounds.{$step}");

        return is_array($b) ? ['min' => (int) $b['min'], 'max' => (int) $b['max']] : null;
    }

    /**
     * @param  array<mixed>  $given  step => hours; a missing step takes its config default
     *
     * @throws InvalidWindowException
     */
    public static function fromInput(array $given): self
    {
        $hours = self::defaultHours();
        foreach ($given as $step => $value) {
            if (! is_string($step) || ! in_array($step, self::STEPS, true)) {
                throw new InvalidWindowException('Unknown deal window "'.(is_string($step) ? $step : (string) $step).'".', (string) $step);
            }
            if (! is_int($value) || $value < 1) {
                throw new InvalidWindowException("The {$step} window must be a whole number of hours, at least 1.", $step);
            }
            $bounds = self::bounds($step);
            if ($bounds === null) {
                if ($value !== $hours[$step]) {
                    throw new InvalidWindowException("The {$step} window is fixed at {$hours[$step]} hours.", $step, $hours[$step], $hours[$step]);
                }
            } elseif ($value < $bounds['min'] || $value > $bounds['max']) {
                throw new InvalidWindowException("The {$step} window must be between {$bounds['min']} and {$bounds['max']} hours.", $step, $bounds['min'], $bounds['max']);
            }
            $hours[$step] = $value;
        }

        return new self($hours);
    }

    /** Null for a legacy payload (version below 2 or no windows). Shape is checked; bounds are not, so an approved deal keeps its windows (DL-R3.5). */
    public static function fromPayload(array $payload): ?self
    {
        if ((int) ($payload['version'] ?? 1) < 2 || ! is_array($payload['windows_hours'] ?? null)) {
            return null;
        }

        return self::fromStored($payload['windows_hours']);
    }

    /** @param array<mixed> $stored */
    public static function fromStored(array $stored): ?self
    {
        $hours = [];
        foreach (self::STEPS as $step) {
            $v = $stored[$step] ?? null;
            if (! is_int($v) || $v < 1) {
                return null;
            }
            $hours[$step] = $v;
        }

        return count($stored) === count(self::STEPS) ? new self($hours) : null;
    }

    /** The windows stored on a deal row or object, or null for a legacy deal. */
    public static function forDeal(object $deal): ?self
    {
        $w = $deal instanceof Deal ? $deal->windows : ($deal->windows_hours ?? null);
        if ($w instanceof self) {
            return $w;
        }
        if (is_string($w)) {
            $w = json_decode($w, true);
        }

        return is_array($w) ? self::fromStored($w) : null;
    }

    public function hours(string $step): int
    {
        return $this->hours[$step];
    }

    /** @return array<string, int> */
    public function toArray(): array
    {
        return $this->hours;
    }

    /** A legacy deal (null) reads config when its deadline is set, exactly as before (DL-R5.1). */
    public static function hoursFor(?self $windows, string $step): int
    {
        return $windows?->hours($step) ?? DeadlineRules::hours($step);
    }
}

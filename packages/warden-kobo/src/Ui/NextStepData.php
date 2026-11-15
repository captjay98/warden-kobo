<?php

declare(strict_types=1);

namespace WardenKobo\Ui;

use Carbon\CarbonImmutable;

/** What a person must do next, who they are, and by when (R19.8). The text comes from the app's `lang/en/next.php`. */
final readonly class NextStepData
{
    public function __construct(public string $textKey, public string $role, public ?CarbonImmutable $deadlineAt)
    {
    }

    /** @return array{text_key: string, role: string, deadline_at: ?string} */
    public function toArray(): array
    {
        return ['text_key' => $this->textKey, 'role' => $this->role, 'deadline_at' => $this->deadlineAt?->toIso8601String()];
    }
}

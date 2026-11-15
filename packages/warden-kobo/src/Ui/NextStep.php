<?php

declare(strict_types=1);

namespace WardenKobo\Ui;

/** Every role screen component implements this, so no screen can omit what the person does next (R19.8, design 18.7). */
interface NextStep
{
    /** Null means nothing is needed from this role right now. */
    public function nextStep(): ?NextStepData;
}

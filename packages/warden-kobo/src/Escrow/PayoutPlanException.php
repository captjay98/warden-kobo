<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use InvalidArgumentException;

/** The payout planner cannot build a plan from this state, event or payload, or the plan is larger than the hold. */
final class PayoutPlanException extends InvalidArgumentException {}

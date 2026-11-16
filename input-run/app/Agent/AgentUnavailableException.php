<?php

declare(strict_types=1);

namespace App\Agent;

use RuntimeException;

/** The agent cannot answer right now. The message is shown to the farmer as it is; no stand-in answer is ever made up (R15.6). */
final class AgentUnavailableException extends RuntimeException
{
}

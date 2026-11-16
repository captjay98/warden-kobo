<?php

declare(strict_types=1);

namespace App\Agent;

/**
 * The one call the agent needs from Amazon Bedrock: the Converse API. A tiny seam so tests use a fake and the app does not
 * need `aws/aws-sdk-php` to load. Throws BedrockError for an AWS service error.
 */
interface BedrockRuntime
{
    /**
     * @param  array<string, mixed>  $request  Converse arguments: modelId, system, messages, toolConfig
     * @return array<string, mixed> the Converse result: output.message.content[], stopReason
     */
    public function converse(array $request): array;
}

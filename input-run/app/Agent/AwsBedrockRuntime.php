<?php

declare(strict_types=1);

namespace App\Agent;

use Aws\BedrockRuntime\BedrockRuntimeClient;
use Aws\Exception\AwsException;

/**
 * Wraps `Aws\BedrockRuntime\BedrockRuntimeClient` (aws/aws-sdk-php, added by task 10.6b). Credentials come from the default
 * provider chain: the Lambda function's IAM role live, so no key is ever configured. The SDK is touched only here.
 */
final class AwsBedrockRuntime implements BedrockRuntime
{
    private ?object $client = null;

    public function __construct(private readonly string $region) {}

    public static function sdkInstalled(): bool
    {
        return class_exists(BedrockRuntimeClient::class);
    }

    public function converse(array $request): array
    {
        $client = $this->client ??= $this->make();
        try {
            return $client->converse($request)->toArray();
        } catch (AwsException $e) {
            throw new BedrockError($e->getAwsErrorMessage() ?: $e->getMessage(), (string) $e->getAwsErrorCode(), $e);
        }
    }

    private function make(): object
    {
        if (! self::sdkInstalled()) {
            // The agent is off rather than faked (R15.6): the caller turns this into the off state.
            throw new BedrockError('The AWS SDK is not installed.', 'ResourceNotFoundException');
        }
        $class = BedrockRuntimeClient::class;

        return new $class(['version' => 'latest', 'region' => $this->region, 'http' => ['timeout' => 40, 'connect_timeout' => 5]]);
    }
}

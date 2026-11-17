<?php
// @target packages/warden-kobo/src/Mcp/Auth/ConnectionTokens.php
namespace WardenKobo\Mcp\Auth;

final class ConnectionTokens
{
    public function __construct(private readonly object $tokens)
    {
    }

    public function connect(object $user, string $label): string
    {
        return $this->tokens->issue($user, $label);
    }
}

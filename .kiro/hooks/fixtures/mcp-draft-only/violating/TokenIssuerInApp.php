<?php
// @target waybill-safe/app/Mcp/Auth/ConnectionTokens.php
namespace App\Mcp\Auth;

final class AppConnectionTokens
{
    public function __construct(private readonly object $source)
    {
    }

    public function make(): string
    {
        return $this->source->issue('buyer');
    }
}

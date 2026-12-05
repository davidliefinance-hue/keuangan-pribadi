<?php

namespace App\Mcp\OAuth;

final class FinancialOAuth
{
    public const SCOPE = 'mcp:use';

    public static function issuer(): string
    {
        return rtrim(config('app.url'), '/');
    }

    public static function resource(): string
    {
        return self::issuer().'/mcp';
    }
}

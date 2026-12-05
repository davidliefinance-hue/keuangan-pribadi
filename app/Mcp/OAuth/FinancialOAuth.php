<?php

namespace App\Mcp\OAuth;

final class FinancialOAuth
{
    public const SCOPE = 'mcp:use';

    public const READ_SCOPE = 'finance:read';

    public const SCOPES = [self::SCOPE, self::READ_SCOPE];

    public static function metadataUrl(): string
    {
        return self::issuer().'/.well-known/oauth-protected-resource/mcp';
    }

    public static function issuer(): string
    {
        return rtrim(config('app.url'), '/');
    }

    public static function resource(): string
    {
        return self::issuer().'/mcp';
    }
}

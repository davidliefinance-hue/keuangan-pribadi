<?php

namespace App\Http\Middleware;

use App\Mcp\OAuth\FinancialOAuth;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Token\Parser;
use Symfony\Component\HttpFoundation\Response;

final class RequireFinancialMcpAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();
        $user = $bearer ? Auth::guard('financial-mcp')->user() : null;

        // Passport verifies the signature, expiry and revocation before these checks.
        if (! $user instanceof User || ! (new Parser(new JoseEncoder))->parse($bearer)->isPermittedFor(FinancialOAuth::resource())) {
            return response()->json(['error' => 'invalid_token'], 401);
        }

        if (! $user->tokenCan(FinancialOAuth::SCOPE) || ! $user->hasActiveSubscription()) {
            return response()->json(['error' => 'access_denied'], 403);
        }

        Auth::shouldUse('financial-mcp');

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Mcp\OAuth\FinancialOAuth;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ValidateFinancialOAuthResource
{
    public function handle(Request $request, Closure $next): Response
    {
        $resource = $request->input('resource');

        // A refresh grant may omit the resource. Its token is still bound to this MCP.
        if ($resource !== FinancialOAuth::resource() && ! ($resource === null && $request->input('grant_type') === 'refresh_token')) {
            return response()->json(['error' => 'invalid_target'], 400);
        }

        if ($request->isMethod('GET') && $request->query('code_challenge_method') !== 'S256') {
            return response()->json(['error' => 'invalid_request', 'error_description' => 'PKCE S256 is required.'], 400);
        }

        return $next($request);
    }
}

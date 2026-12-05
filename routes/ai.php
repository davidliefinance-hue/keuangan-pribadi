<?php

use App\Http\Middleware\RequireFinancialMcpAccess;
use App\Mcp\OAuth\FinancialOAuth;
use App\Mcp\Servers\PersonalFinanceServer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Server\Http\Controllers\OAuthRegisterController;
use Laravel\Passport\Http\Controllers\AccessTokenController;
use Laravel\Passport\Http\Controllers\ApproveAuthorizationController;
use Laravel\Passport\Http\Controllers\AuthorizationController;
use Laravel\Passport\Http\Controllers\DenyAuthorizationController;

if (! config('mcp.enabled')) {
    return;
}

Route::get('/.well-known/oauth-protected-resource/mcp', fn () => response()->json([
    'resource' => FinancialOAuth::resource(),
    'authorization_servers' => [FinancialOAuth::issuer()],
    'scopes_supported' => FinancialOAuth::SCOPES,
    'bearer_methods_supported' => ['header'],
]));

Route::get('/.well-known/oauth-authorization-server', fn () => response()->json([
    'issuer' => FinancialOAuth::issuer(),
    'authorization_endpoint' => FinancialOAuth::issuer().'/oauth/authorize',
    'token_endpoint' => FinancialOAuth::issuer().'/oauth/token',
    'registration_endpoint' => FinancialOAuth::issuer().'/oauth/register',
    'response_types_supported' => ['code'],
    'code_challenge_methods_supported' => ['S256'],
    'scopes_supported' => FinancialOAuth::SCOPES,
    'grant_types_supported' => ['authorization_code', 'refresh_token'],
    'token_endpoint_auth_methods_supported' => ['none'],
]));

Route::post('/oauth/register', function (Request $request, OAuthRegisterController $controller) {
    foreach ((array) $request->input('redirect_uris') as $uri) {
        if (! is_string($uri) || ! preg_match('~\Ahttps://chatgpt\.com/(?:connector/oauth/[A-Za-z0-9_-]+|connector_platform_oauth_redirect)\z~', $uri)) {
            return response()->json(['error' => 'invalid_redirect_uri'], 400);
        }
    }

    $response = $controller($request);

    if ($response->getStatusCode() === 201) {
        $response->setData([...$response->getData(true), 'scope' => implode(' ', FinancialOAuth::SCOPES)]);
    }

    return $response;
})->middleware('throttle:10,1')->name('mcp.oauth.register');

Route::prefix('oauth')->name('passport.')->group(function () {
    Route::get('/authorize', [AuthorizationController::class, 'authorize'])
        ->middleware(['web', 'throttle:30,1', 'mcp.resource'])
        ->name('authorizations.authorize');

    Route::post('/authorize', [ApproveAuthorizationController::class, 'approve'])
        ->middleware(['web', 'auth', 'subscription', 'throttle:30,1'])
        ->name('authorizations.approve');

    Route::delete('/authorize', [DenyAuthorizationController::class, 'deny'])
        ->middleware(['web', 'auth', 'throttle:30,1'])
        ->name('authorizations.deny');

    Route::post('/token', [AccessTokenController::class, 'issueToken'])
        ->middleware(['throttle:30,1', 'mcp.resource'])
        ->name('token');
});

Mcp::web('/mcp', PersonalFinanceServer::class)
    ->middleware(['throttle:60,1', RequireFinancialMcpAccess::class]);

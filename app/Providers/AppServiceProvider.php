<?php

namespace App\Providers;

use App\Mcp\OAuth\FinancialAccessToken;
use App\Mcp\OAuth\FinancialOAuth;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Server\Middleware\AddWwwAuthenticateHeader;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Passport::ignoreRoutes();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! config('mcp.enabled')) {
            return;
        }

        Passport::useAccessTokenEntity(FinancialAccessToken::class);
        Passport::tokensCan([
            FinancialOAuth::SCOPE => 'Menggunakan alat Keuangan Pribadi di ChatGPT',
            FinancialOAuth::READ_SCOPE => 'Membaca ringkasan pemasukan, pengeluaran, saldo, dan anggaran per pos',
        ]);
        Passport::defaultScopes([FinancialOAuth::SCOPE]);
        Passport::tokensExpireIn(now()->addMinutes(30));
        Passport::refreshTokensExpireIn(now()->addDays(14));
        Passport::authorizationView('mcp.authorize');

        AddWwwAuthenticateHeader::resolveResourceMetadataUrlUsing(FinancialOAuth::metadataUrl(...));
    }
}

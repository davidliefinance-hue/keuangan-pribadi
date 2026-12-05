<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Modul aplikasi hanya bisa diakses user dengan langganan aktif.
 * User pending/ditolak/ditangguhkan/kedaluwarsa diarahkan ke halaman
 * status langganan; admin selalu lolos.
 */
class EnsureSubscriptionActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->hasActiveSubscription()) {
            return redirect()->route('langganan');
        }

        return $next($request);
    }
}

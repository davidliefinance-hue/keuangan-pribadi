<?php

namespace App\Http\Controllers;

use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function __invoke(SubscriptionService $subscription): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route(auth()->user()->is_admin ? 'admin.pembayaran' : 'dashboard');
        }

        return view('landing', [
            'price' => $subscription->price(),
            'months' => $subscription->months(),
        ]);
    }
}

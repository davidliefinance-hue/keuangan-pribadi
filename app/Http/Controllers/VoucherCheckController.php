<?php

namespace App\Http\Controllers;

use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VoucherCheckController extends Controller
{
    /**
     * Cek kode voucher (dipakai form daftar & perpanjangan via fetch).
     */
    public function __invoke(Request $request, SubscriptionService $subscription): JsonResponse
    {
        $validated = $request->validate(['code' => ['required', 'string', 'max:50']]);

        $info = $subscription->priceInfo($validated['code']);

        if ($info['error']) {
            return response()->json(['valid' => false, 'message' => $info['error']]);
        }

        return response()->json([
            'valid' => true,
            'message' => 'Voucher '.$info['voucher']->code.' diterapkan — diskon '.$info['voucher']->discountLabel().'.',
            'price' => $info['price'],
            'discount' => $info['discount'],
            'final' => $info['final'],
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function __construct(private readonly SubscriptionService $subscription) {}

    public function show(Request $request): View
    {
        $user = $request->user();

        $latestPayment = Payment::where('user_id', $user->id)->latest()->first();
        $hasPendingPayment = Payment::where('user_id', $user->id)->where('status', 'pending')->exists();

        // Form bayar/perpanjang muncul bila tidak ada pembayaran yang sedang
        // menunggu verifikasi, dan akun memang butuh/boleh memperpanjang.
        $canSubmit = ! $hasPendingPayment
            && $this->subscription->isPaid()
            && in_array($user->status, ['active', 'rejected'], true)
            && ! $user->is_admin;

        return view('subscription.status', [
            'user' => $user,
            'latestPayment' => $latestPayment,
            'hasPendingPayment' => $hasPendingPayment,
            'canSubmit' => $canSubmit,
            'price' => $this->subscription->price(),
            'months' => $this->subscription->months(),
            'bankInfo' => $this->subscription->bankInfo(),
        ]);
    }

    public function renew(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_if($user->is_admin, 403);

        if (! $this->subscription->isPaid()) {
            return redirect()->route('langganan')->with('error', 'Langganan saat ini gratis — tidak perlu pembayaran.');
        }

        if (Payment::where('user_id', $user->id)->where('status', 'pending')->exists()) {
            return redirect()->route('langganan')->with('error', 'Masih ada pembayaran yang menunggu verifikasi admin.');
        }

        $validated = $request->validate([
            'voucher_code' => ['nullable', 'string', 'max:50'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ], [], [
            'voucher_code' => 'kode voucher',
            'proof' => 'bukti pembayaran',
        ]);

        $info = $this->subscription->priceInfo($validated['voucher_code'] ?? null);

        if ($info['error']) {
            return back()->withErrors(['voucher_code' => $info['error']])->withInput();
        }

        Payment::create([
            'user_id' => $user->id,
            'type' => $user->status === 'rejected' ? 'registration' : 'renewal',
            'amount_due' => $info['price'],
            'voucher_id' => $info['voucher']?->id,
            'voucher_code' => $info['voucher']?->code,
            'discount_amount' => $info['discount'],
            'amount_final' => $info['final'],
            'proof_path' => $request->file('proof')->store('bukti-pembayaran'),
            'status' => 'pending',
        ]);

        // Akun yang sebelumnya ditolak kembali ke antrean verifikasi.
        if ($user->status === 'rejected') {
            $user->update(['status' => 'pending']);
        }

        return redirect()->route('langganan')
            ->with('success', 'Bukti pembayaran terkirim — menunggu verifikasi admin.');
    }
}

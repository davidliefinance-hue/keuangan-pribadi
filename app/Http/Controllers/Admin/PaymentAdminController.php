<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentAdminController extends Controller
{
    public function __construct(private readonly SubscriptionService $subscription) {}

    public function index(): View
    {
        $payments = Payment::with(['user', 'voucher', 'approver'])
            ->orderByRaw("FIELD(status, 'pending', 'rejected', 'approved')")
            ->latest()
            ->get();

        return view('admin.payments', [
            'payments' => $payments,
            'pendingCount' => $payments->where('status', 'pending')->count(),
        ]);
    }

    public function proof(Payment $payment): StreamedResponse
    {
        abort_unless($payment->proof_path && Storage::exists($payment->proof_path), 404);

        return Storage::response($payment->proof_path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function approve(Request $request, Payment $payment): RedirectResponse
    {
        if ($payment->status !== 'pending') {
            return redirect()->route('admin.pembayaran')
                ->with('error', 'Pembayaran ini sudah diproses.');
        }

        $this->subscription->approve($payment, $request->user());

        return redirect()->route('admin.pembayaran')
            ->with('success', 'Pembayaran '.$payment->user->name.' disetujui — akun aktif s/d '
                .$payment->user->fresh()->active_until->format('d/m/Y').'.');
    }

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        if ($payment->status !== 'pending') {
            return redirect()->route('admin.pembayaran')
                ->with('error', 'Pembayaran ini sudah diproses.');
        }

        $validated = $request->validate(
            ['admin_note' => ['nullable', 'string', 'max:255']],
            [],
            ['admin_note' => 'alasan penolakan'],
        );

        $this->subscription->reject($payment, $request->user(), $validated['admin_note'] ?? null);

        return redirect()->route('admin.pembayaran')
            ->with('success', 'Pembayaran '.$payment->user->name.' ditolak.');
    }
}

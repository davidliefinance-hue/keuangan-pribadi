<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;

/**
 * Aturan langganan: harga & durasi dari Settings, perhitungan diskon voucher,
 * serta proses persetujuan/penolakan pembayaran oleh admin.
 */
class SubscriptionService
{
    public function price(): float
    {
        return (float) Setting::get('subscription_price', 0);
    }

    public function months(): int
    {
        return max((int) Setting::get('subscription_months', 12), 1);
    }

    public function bankInfo(): string
    {
        return (string) Setting::get('subscription_bank_info', '');
    }

    public function isPaid(): bool
    {
        return $this->price() > 0;
    }

    /**
     * Hitung harga akhir untuk sebuah kode voucher (boleh null).
     *
     * @return array{price: float, voucher: ?Voucher, discount: float, final: float, error: ?string}
     */
    public function priceInfo(?string $voucherCode): array
    {
        $price = $this->price();
        $result = ['price' => $price, 'voucher' => null, 'discount' => 0.0, 'final' => $price, 'error' => null];

        $code = trim((string) $voucherCode);

        if ($code === '') {
            return $result;
        }

        $voucher = Voucher::query()->whereRaw('UPPER(code) = ?', [mb_strtoupper($code)])->first();

        if (! $voucher || ! $voucher->isUsable()) {
            $result['error'] = 'Kode voucher tidak valid atau sudah tidak berlaku.';

            return $result;
        }

        $discount = $voucher->discountFor($price);

        $result['voucher'] = $voucher;
        $result['discount'] = $discount;
        $result['final'] = round(max($price - $discount, 0), 2);

        return $result;
    }

    /**
     * Setujui pembayaran: aktifkan user + perpanjang masa aktif + hitung pemakaian voucher.
     */
    public function approve(Payment $payment, User $admin): void
    {
        DB::transaction(function () use ($payment, $admin) {
            $payment->update([
                'status' => 'approved',
                'admin_note' => null,
                'approved_at' => now(),
                'approved_by' => $admin->id,
            ]);

            $user = $payment->user;

            // Perpanjangan dihitung dari masa aktif tersisa (bila masih ada),
            // atau dari hari ini bila sudah lewat/belum pernah aktif.
            $base = ($user->active_until && ! $user->isSubscriptionExpired())
                ? $user->active_until
                : now();

            $user->update([
                'status' => 'active',
                'active_until' => $base->copy()->addMonths($this->months())->toDateString(),
            ]);

            if ($payment->voucher_id && $payment->voucher) {
                $payment->voucher->increment('used_count');
            }
        });
    }

    public function reject(Payment $payment, User $admin, ?string $note): void
    {
        DB::transaction(function () use ($payment, $admin, $note) {
            $payment->update([
                'status' => 'rejected',
                'admin_note' => $note,
                'approved_at' => null,
                'approved_by' => $admin->id,
            ]);

            // Pendaftaran yang ditolak menahan akun pada status ditolak;
            // perpanjangan yang ditolak tidak mengubah status akun berjalan.
            if ($payment->type === 'registration') {
                $payment->user->update(['status' => 'rejected']);
            }
        });
    }
}

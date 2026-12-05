<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Akun admin + pengaturan langganan awal + contoh voucher.
 * GANTI kata sandi admin segera setelah login pertama!
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@keuangan.test'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('admin12345'),
                'is_admin' => true,
                'status' => 'active',
            ],
        );

        if (! $admin->is_admin) {
            $admin->update(['is_admin' => true, 'status' => 'active']);
        }

        // Pengaturan langganan awal (hanya diisi bila belum ada).
        if (Setting::get('subscription_price') === null) {
            Setting::set('subscription_price', 100_000);
            Setting::set('subscription_months', 12);
            Setting::set('subscription_bank_info', "BCA 1234567890 a.n. Keuangan Pribadi\nKonfirmasi WA: 0812-3456-7890");
        }

        foreach ([
            ['code' => 'HEMAT50', 'discount_type' => 'percent', 'discount_value' => 50, 'max_uses' => 100],
            ['code' => 'POTONGAN25RB', 'discount_type' => 'fixed', 'discount_value' => 25_000, 'max_uses' => null],
        ] as $voucher) {
            Voucher::firstOrCreate(['code' => $voucher['code']], $voucher + ['is_active' => true]);
        }

        $this->command?->info('Admin siap: admin@keuangan.test / admin12345 — segera ganti kata sandinya.');
        $this->command?->info('Voucher contoh: HEMAT50 (50%), POTONGAN25RB (Rp 25.000).');
    }
}

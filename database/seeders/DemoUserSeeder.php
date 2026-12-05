<?php

namespace Database\Seeders;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Child;
use App\Models\DpaLevel;
use App\Models\DpaPlan;
use App\Models\DpsPlan;
use App\Models\FamilyProfile;
use App\Models\NeracaItem;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CheckupSessionFactory;
use App\Services\UserProvisioner;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * User demo lengkap untuk mencoba seluruh modul:
 * email demo@keuangan.test — kata sandi "password".
 *
 * Riwayat keuangan di-seed dari Januari tahun lalu s/d bulan berjalan,
 * dengan beberapa bulan yang sengaja dibuat "tidak sehat" (defisit, tanpa
 * investasi, pemasukan di bawah rencana) agar panel peringatan dashboard
 * punya contoh nyata.
 */
class DemoUserSeeder extends Seeder
{
    /** Anggaran bulanan per kategori (nama kategori => nominal). */
    private const BUDGET_PLAN = [
        'Gaji Suami' => 15_000_000,
        'Gaji Istri' => 8_000_000,
        'Bahan Baku Masakan' => 2_500_000,
        'Makan di Luar Rumah' => 1_500_000,
        'Listrik' => 600_000,
        'Internet' => 450_000,
        'Pulsa / Paket Data' => 300_000,
        'BBM' => 800_000,
        'Tol' => 250_000,
        'Uang Sekolah Anak' => 1_200_000,
        'Kursus / Les' => 500_000,
        'Asuransi Kesehatan' => 750_000,
        'Perpuluhan / Zakat' => 2_300_000,
        'Cicilan KPR' => 4_500_000,
        'Reksadana' => 2_000_000,
        'Deposito' => 1_000_000,
    ];

    public function run(): void
    {
        $user = User::where('email', 'demo@keuangan.test')->first();

        if ($user) {
            // User sudah ada — segarkan riwayat keuangannya saja.
            Transaction::withoutGlobalScopes()->where('user_id', $user->id)->delete();
            Budget::withoutGlobalScopes()->where('user_id', $user->id)->delete();
            $this->seedFinancialHistory($user);

            $this->command?->info('Riwayat keuangan demo diperbarui (Januari tahun lalu s/d bulan ini).');

            return;
        }

        $user = User::create([
            'name' => 'Demo Keluarga',
            'email' => 'demo@keuangan.test',
            'password' => Hash::make('password'),
        ]);

        app(UserProvisioner::class)->provision($user);
        $this->seedFamily($user);
        $this->seedFinancialHistory($user);
        $this->seedCheckup($user);

        $this->command?->info('User demo dibuat: demo@keuangan.test / password');
    }

    private function seedFamily(User $user): void
    {
        $profile = FamilyProfile::withoutGlobalScopes()->where('user_id', $user->id)->first();
        $profile->update([
            'husband_name' => 'Andi Wijaya',
            'husband_age' => 36,
            'wife_name' => 'Rina Wijaya',
            'wife_age' => 33,
            'retirement_age' => 55,
            'life_expectancy' => 78,
            'husband_income_monthly' => 15_000_000,
            'wife_income_monthly' => 8_000_000,
        ]);

        Child::withoutGlobalScopes()->create([
            'user_id' => $user->id,
            'family_profile_id' => $profile->id,
            'name' => 'Kevin',
            'birth_date' => now()->subYears(4)->subMonths(3),
            'tk_entry_age_years' => 5,
            'sort_order' => 0,
        ]);

        Child::withoutGlobalScopes()->create([
            'user_id' => $user->id,
            'family_profile_id' => $profile->id,
            'name' => 'Naomi',
            'birth_date' => now()->subYears(1)->subMonths(1),
            'tk_entry_age_years' => 5,
            'sort_order' => 1,
        ]);
    }

    /**
     * Riwayat anggaran + transaksi Januari tahun lalu s/d bulan berjalan.
     */
    private function seedFinancialHistory(User $user): void
    {
        $categories = Category::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('name');

        $lastYear = now()->year - 1;

        // Skenario per bulan (kunci "Y-m") agar peringatan dashboard punya contoh:
        // - skip_investment : bulan tanpa alokasi menabung/investasi
        // - wife_income_factor : gaji istri tidak penuh (pemasukan < rencana)
        // - expense_factor : pengeluaran membengkak (jebol anggaran / defisit)
        // - extra : pengeluaran tambahan sekali jalan (kategori => nominal)
        // - extra_income : pemasukan tambahan (THR dsb.)
        $scenarios = [
            "{$lastYear}-03" => ['skip_investment' => true],
            "{$lastYear}-04" => ['extra_income' => ['THR Suami' => 15_000_000, 'THR Istri' => 8_000_000]],
            "{$lastYear}-05" => ['wife_income_factor' => 0.5],
            "{$lastYear}-06" => ['expense_factor' => 1.35, 'extra' => ['Perjalanan Wisata' => 6_000_000]],
            "{$lastYear}-08" => ['skip_investment' => true, 'expense_factor' => 1.15],
            "{$lastYear}-12" => [
                'skip_investment' => true,
                'expense_factor' => 1.4,
                'extra' => ['Perjalanan Wisata' => 10_000_000, 'Sumbangan' => 3_000_000],
            ],
            (string) now()->year.'-02' => ['skip_investment' => true],
            (string) now()->year.'-03' => ['wife_income_factor' => 0.6],
            (string) now()->year.'-04' => ['extra_income' => ['THR Suami' => 15_000_000, 'THR Istri' => 8_000_000]],
            (string) now()->year.'-06' => ['expense_factor' => 1.3, 'extra' => ['Biaya Dokter / RS' => 4_500_000]],
        ];

        $period = Carbon::create($lastYear, 1, 1);
        $end = now()->startOfMonth();

        while ($period->lte($end)) {
            $this->seedMonth($user, $categories, $period, $scenarios[$period->format('Y-m')] ?? []);

            $period->addMonth();
        }
    }

    private function seedMonth(User $user, $categories, Carbon $period, array $scenario): void
    {
        foreach (self::BUDGET_PLAN as $categoryName => $amount) {
            $category = $categories->get($categoryName);
            if (! $category) {
                continue;
            }

            Budget::withoutGlobalScopes()->create([
                'user_id' => $user->id,
                'category_id' => $category->id,
                'year' => $period->year,
                'month' => $period->month,
                'amount' => $amount,
                'frequency' => 'monthly',
            ]);

            $isInvestment = $category->type === 'investment';
            $isIncome = $category->type === 'income';
            $isDebt = $category->type === 'debt';

            // Bulan tanpa alokasi menabung: transaksi investasi dilewati.
            if ($isInvestment && ($scenario['skip_investment'] ?? false)) {
                continue;
            }

            $actual = $amount;

            if ($isIncome) {
                if ($categoryName === 'Gaji Istri') {
                    $actual = $amount * ($scenario['wife_income_factor'] ?? 1.0);
                }
            } elseif ($isDebt || $isInvestment) {
                // Cicilan & setoran investasi nominalnya tetap.
            } else {
                // Pengeluaran hidup: variasi deterministik ±12% + faktor skenario.
                $variance = 1 + (crc32($categoryName.$period->format('Ym')) % 25 - 12) / 100;
                $actual = $amount * $variance * ($scenario['expense_factor'] ?? 1.0);
            }

            if ($actual <= 0) {
                continue;
            }

            Transaction::withoutGlobalScopes()->create([
                'user_id' => $user->id,
                'category_id' => $category->id,
                'date' => $period->copy()->startOfMonth()->addDays(crc32($categoryName) % 25),
                'amount' => round($actual, -3),
                'note' => 'Demo '.$period->translatedFormat('M Y'),
            ]);
        }

        // Pengeluaran tambahan sekali jalan (liburan, RS, sumbangan besar).
        foreach ($scenario['extra'] ?? [] as $categoryName => $amount) {
            $category = $categories->get($categoryName);
            if (! $category) {
                continue;
            }

            Transaction::withoutGlobalScopes()->create([
                'user_id' => $user->id,
                'category_id' => $category->id,
                'date' => $period->copy()->startOfMonth()->addDays(14),
                'amount' => $amount,
                'note' => 'Demo '.$period->translatedFormat('M Y'),
            ]);
        }

        // Pemasukan tambahan (THR dsb.).
        foreach ($scenario['extra_income'] ?? [] as $categoryName => $amount) {
            $category = $categories->get($categoryName);
            if (! $category) {
                continue;
            }

            Transaction::withoutGlobalScopes()->create([
                'user_id' => $user->id,
                'category_id' => $category->id,
                'date' => $period->copy()->startOfMonth()->addDays(5),
                'amount' => $amount,
                'note' => 'THR '.$period->year,
            ]);
        }
    }

    private function seedCheckup(User $user): void
    {
        $session = app(CheckupSessionFactory::class)->create($user, now()->year, 'Check-up demo');

        $neracaValues = [
            'Tabungan' => 35_000_000,
            'Deposito 1 Bulan' => 50_000_000,
            'Reksadana Pasar Uang' => 25_000_000,
            'Reksadana Saham 1' => 90_000_000,
            'Logam Mulia' => 45_000_000,
            'Rumah Pertama (dihuni)' => 850_000_000,
            'Kendaraan 1' => 180_000_000,
            'KPR 1' => 320_000_000,
            'KKB 1' => 60_000_000,
        ];

        foreach ($neracaValues as $name => $amount) {
            NeracaItem::withoutGlobalScopes()
                ->where('checkup_session_id', $session->id)
                ->where('name', $name)
                ->update(['amount' => $amount]);
        }

        DpsPlan::withoutGlobalScopes()->create([
            'user_id' => $user->id,
            'checkup_session_id' => $session->id,
            'monthly_cost_now' => 12_000_000,
            'current_age' => 36,
            'retirement_age' => 55,
            'life_expectancy' => 78,
            'current_savings' => 110_000_000,
            'inflation_pct' => 6,
            'return_pct' => 10,
            'cost_reduction_pct' => 20,
        ]);

        $anak1 = Child::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->orderBy('sort_order')
            ->first();

        if (! $anak1) {
            return;
        }

        $dpaPlan = DpaPlan::withoutGlobalScopes()->create([
            'user_id' => $user->id,
            'checkup_session_id' => $session->id,
            'child_id' => $anak1->id,
            'inflation_pct' => 8,
            'return_short_pct' => 4,
            'return_medium_pct' => 6,
            'return_long_pct' => 10,
            'months_ahead_ready' => 6,
            'existing_fund' => 20_000_000,
        ]);

        foreach ([
            'tk' => [5, 32_000_000], 'sd' => [6, 35_000_000], 'smp' => [12, 40_000_000],
            'smu' => [15, 50_000_000], 's1' => [18, 100_000_000],
        ] as $level => [$entryAge, $uangPangkal]) {
            DpaLevel::create([
                'dpa_plan_id' => $dpaPlan->id,
                'level' => $level,
                'entry_age_years' => $entryAge,
                'uang_pangkal' => $uangPangkal,
                'insurance_value' => 0,
            ]);
        }
    }
}

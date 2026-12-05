<?php

namespace App\Services;

use App\Models\FamilyProfile;
use App\Models\CheckupSession;

/**
 * Ringkasan Neraca: subtotal per bucket, kekayaan bersih, dan health check
 * ala workbook keuangan — target kekayaan bersih minimal (usia × income setahun) ÷ 10.
 */
class NeracaService
{
    public function summary(CheckupSession $session, ?FamilyProfile $profile = null): array
    {
        $items = $session->neracaItems;

        $assets = $items->where('side', 'asset');
        $liabilities = $items->where('side', 'liability');

        $buckets = [
            'likuid' => (float) $assets->where('bucket', 'likuid')->sum('amount'),
            'arus_kas_plus' => (float) $assets->where('bucket', 'arus_kas_plus')->sum('amount'),
            'arus_kas_minus' => (float) $assets->where('bucket', 'arus_kas_minus')->sum('amount'),
        ];

        $totalAssets = (float) $assets->sum('amount');
        $totalLiabilities = (float) $liabilities->sum('amount');
        $netWorth = $totalAssets - $totalLiabilities;

        $check = null;

        if ($profile && $profile->husband_age && $profile->totalMonthlyIncome() > 0) {
            $annualIncome = $profile->totalMonthlyIncome() * 12;
            $target = $profile->husband_age * $annualIncome / 10;
            $diff = $netWorth - $target;

            $check = [
                'age' => (int) $profile->husband_age,
                'annual_income' => $annualIncome,
                'target' => $target,
                'diff' => $diff,
                'status' => $diff >= 0 ? 'ok' : 'warn',
                'verdict' => $diff >= 0
                    ? 'Kekayaan bersih Anda sudah di atas target usia (rule: usia × income setahun ÷ 10). Pertahankan!'
                    : 'Kekayaan bersih masih di bawah target usia — perbesar porsi investasi dan kurangi aset konsumtif.',
            ];
        }

        return [
            'buckets' => $buckets,
            'total_assets' => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'net_worth' => $netWorth,
            'check' => $check,
        ];
    }
}

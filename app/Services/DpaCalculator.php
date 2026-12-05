<?php

namespace App\Services;

use App\Models\DpaLevel;
use App\Models\DpaPlan;

/**
 * Kalkulator Dana Pendidikan Anak (sheet DPA1-4 workbook keuangan).
 *
 * Per jenjang (TK s/d S2):
 *  - kapan uang pangkal harus siap = umur masuk − usia anak − buffer bulan di depan,
 *  - biaya masa depan = uang pangkal × (1 + inflasi pendidikan)^tahun,
 *  - rekomendasi produk mengikuti horizon (RD Pasar Uang / Pendapatan Tetap / Saham),
 *  - dana existing dialokasikan waterfall ke jenjang yang jatuh tempo lebih dulu
 *    (senilai present value kebutuhannya),
 *  - sisa kebutuhan dicicil dengan PMT awal-periode (type=1, konvensi workbook keuangan).
 */
class DpaCalculator
{
    public const HORIZONS = [
        'short' => ['label' => 'RD Pasar Uang', 'max_months' => 24],
        'medium' => ['label' => 'RD Pendapatan Tetap', 'max_months' => 60],
        'long' => ['label' => 'RD Saham', 'max_months' => null],
    ];

    public function __construct(private readonly FinancialCalculator $calc) {}

    /**
     * @return array{levels: array<int, array<string, mixed>>, totals: array<string, float>, fund_left: float}
     */
    public function analyze(DpaPlan $plan): array
    {
        $child = $plan->child;
        $childAgeMonths = $child->ageInMonths();
        $inflation = (float) $plan->inflation_pct / 100;
        $buffer = (int) $plan->months_ahead_ready;

        $rows = [];

        foreach ($plan->levels->sortBy(fn (DpaLevel $l) => $l->entry_age_years) as $level) {
            if ((float) $level->uang_pangkal <= 0) {
                continue;
            }

            $monthsToEntry = max((int) $level->entry_age_years * 12 - $childAgeMonths, 0);
            $monthsToPay = max($monthsToEntry - $buffer, 0);
            $years = $monthsToPay / 12;

            $futureCost = (float) $level->uang_pangkal * (1 + $inflation) ** $years;
            $netCost = max($futureCost - (float) $level->insurance_value, 0.0);

            [$horizonKey, $returnPct] = $this->horizonFor($monthsToPay, $plan);
            $monthlyRate = $this->calc->monthlyRate($returnPct / 100);

            $rows[] = [
                'level' => $level->level,
                'level_label' => DpaLevel::LEVELS[$level->level],
                'entry_age_years' => (int) $level->entry_age_years,
                'months_to_entry' => $monthsToEntry,
                'months_to_pay' => $monthsToPay,
                'uang_pangkal' => (float) $level->uang_pangkal,
                'insurance_value' => (float) $level->insurance_value,
                'future_cost' => $futureCost,
                'net_cost' => $netCost,
                'horizon' => $horizonKey,
                'product' => self::HORIZONS[$horizonKey]['label'],
                'return_pct' => $returnPct,
                'monthly_rate' => $monthlyRate,
            ];
        }

        // Waterfall: dana existing dialokasikan ke jenjang yang jatuh tempo lebih dulu.
        usort($rows, fn ($a, $b) => $a['months_to_pay'] <=> $b['months_to_pay']);
        $fundLeft = (float) $plan->existing_fund;

        foreach ($rows as &$row) {
            $pvNeed = $row['months_to_pay'] > 0
                ? $row['net_cost'] / (1 + $row['monthly_rate']) ** $row['months_to_pay']
                : $row['net_cost'];

            $allocated = min($fundLeft, $pvNeed);
            $fundLeft -= $allocated;

            $coveredFv = $row['months_to_pay'] > 0
                ? $allocated * (1 + $row['monthly_rate']) ** $row['months_to_pay']
                : $allocated;

            $remaining = max($row['net_cost'] - $coveredFv, 0.0);

            $installment = 0.0;
            if ($remaining > 0.005) {
                $installment = $row['months_to_pay'] > 0
                    ? abs($this->calc->pmt($row['monthly_rate'], $row['months_to_pay'], 0, -$remaining, 1))
                    : $remaining; // sudah jatuh tempo — harus dibayar sekarang
            }

            $row['allocated_fund'] = $allocated;
            $row['covered_fv'] = $coveredFv;
            $row['remaining_need'] = $remaining;
            $row['monthly_installment'] = $installment;
            $row['installment_count'] = $remaining > 0.005 ? $row['months_to_pay'] : 0;
        }
        unset($row);

        return [
            'levels' => $rows,
            'totals' => [
                'uang_pangkal' => array_sum(array_column($rows, 'uang_pangkal')),
                'future_cost' => array_sum(array_column($rows, 'future_cost')),
                'remaining_need' => array_sum(array_column($rows, 'remaining_need')),
                'monthly_installment' => array_sum(array_column($rows, 'monthly_installment')),
            ],
            'fund_left' => $fundLeft,
        ];
    }

    /**
     * @return array{0: string, 1: float}
     */
    private function horizonFor(int $monthsToPay, DpaPlan $plan): array
    {
        return match (true) {
            $monthsToPay < 24 => ['short', (float) $plan->return_short_pct],
            $monthsToPay < 60 => ['medium', (float) $plan->return_medium_pct],
            default => ['long', (float) $plan->return_long_pct],
        };
    }
}

<?php

namespace App\Services;

use App\Models\FinancialGoal;

/**
 * Perhitungan tujuan keuangan (modul Tujuan Keuangan): nilai masa depan tujuan
 * setelah inflasi, dan cicilan investasi bulanan yang diperlukan.
 */
class GoalCalculator
{
    public const DEFAULT_INFLATION = 0.06;

    /** Rekomendasi produk per horizon, mengikuti asumsi DPA workbook keuangan. */
    public const PRODUCT_BY_HORIZON = [
        'pendek' => ['label' => 'Reksadana Pasar Uang', 'return_pct' => 4.0],
        'menengah' => ['label' => 'Reksadana Pendapatan Tetap', 'return_pct' => 6.0],
        'panjang' => ['label' => 'Reksadana Saham', 'return_pct' => 10.0],
    ];

    public function __construct(private readonly FinancialCalculator $calc) {}

    public static function horizonFromMonths(int $months): string
    {
        return match (true) {
            $months <= 24 => 'pendek',
            $months <= 60 => 'menengah',
            default => 'panjang',
        };
    }

    /**
     * @return array{future_value: float, existing_fund_fv: float, net_needed: float, monthly_saving: float}
     */
    public function analyze(FinancialGoal $goal, float $inflation = self::DEFAULT_INFLATION): array
    {
        $months = max((int) $goal->target_months, 1);
        $futureValue = (float) $goal->amount_today * (1 + $inflation) ** ($months / 12);

        $returnMonthly = $this->calc->monthlyRate((float) $goal->expected_return_pct / 100);

        $existingFundFv = (float) $goal->existing_fund > 0
            ? $this->calc->fv($returnMonthly, $months, 0, -(float) $goal->existing_fund)
            : 0.0;

        $netNeeded = max($futureValue - $existingFundFv, 0.0);

        $monthlySaving = $netNeeded > 0
            ? abs($this->calc->pmt($returnMonthly, $months, 0, -$netNeeded))
            : 0.0;

        return [
            'future_value' => $futureValue,
            'existing_fund_fv' => $existingFundFv,
            'net_needed' => $netNeeded,
            'monthly_saving' => $monthlySaving,
        ];
    }
}

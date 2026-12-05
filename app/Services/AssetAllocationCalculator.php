<?php

namespace App\Services;

use App\Models\AssetAllocation;

/**
 * Kolom hitung sheet "Alokasi Aset" workbook keuangan: ekspektasi hasil (teori),
 * pertumbuhan riil, CAGR, dan pencapaian riil vs teori.
 */
class AssetAllocationCalculator
{
    /**
     * @return array{
     *     invested: float, years: float, expected_value: float, growth: float,
     *     cagr: ?float, pct_growth: ?float, achievement: ?float
     * }
     */
    public function analyze(AssetAllocation $allocation): array
    {
        $invested = (float) $allocation->initial_amount + (float) $allocation->top_up_amount;
        $rate = (float) $allocation->expected_return_pct / 100;

        $years = $allocation->variant === 'tahun_ini'
            ? 1.0
            : (float) ($allocation->duration_years ?? 0);

        $expectedValue = $invested > 0 && $years > 0
            ? $invested * (1 + $rate) ** $years
            : 0.0;

        $current = (float) $allocation->current_value;
        $growth = $current - $invested;

        $cagr = ($invested > 0 && $years > 0 && $current > 0)
            ? ($current / $invested) ** (1 / $years) - 1
            : null;

        return [
            'invested' => $invested,
            'years' => $years,
            'expected_value' => $expectedValue,
            'growth' => $growth,
            'cagr' => $cagr,
            'pct_growth' => $invested > 0 ? $growth / $invested : null,
            'achievement' => $expectedValue > 0 ? $current / $expectedValue : null,
        ];
    }
}

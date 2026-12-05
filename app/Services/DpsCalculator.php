<?php

namespace App\Services;

use App\Models\DpsPlan;

/**
 * Kalkulator Dana Pensiun (sheet DPS workbook keuangan) — 4 skenario:
 *   1. Uang pensiun diambil sampai habis di akhir usia (anuitas), tanpa pengurangan biaya.
 *   2. Sama dengan 1, dengan pengurangan % biaya di masa pensiun.
 *   3. Uang pensiun abadi/utuh (hidup dari hasil investasinya saja), tanpa pengurangan.
 *   4. Sama dengan 3, dengan pengurangan % biaya.
 *
 * Semua rate bulanan memakai pembagian sederhana tahunan/12 (konvensi standar).
 */
class DpsCalculator
{
    public function __construct(private readonly FinancialCalculator $calc) {}

    /**
     * @return array{
     *     months_to_retirement: int, retirement_months: int, cost_at_retirement: float,
     *     scenarios: array<int, array{no: int, title: string, description: string,
     *         monthly_pension: float, corpus: float, monthly_saving: ?float}>
     * }
     */
    public function analyze(DpsPlan $plan): array
    {
        $monthsToRetirement = max(((int) $plan->retirement_age - (int) $plan->current_age) * 12, 0);
        $retirementMonths = max(((int) $plan->life_expectancy - (int) $plan->retirement_age) * 12, 0);

        $inflationMonthly = $this->calc->monthlyRate((float) $plan->inflation_pct / 100);
        $returnMonthly = $this->calc->monthlyRate((float) $plan->return_pct / 100);
        $returnAnnual = (float) $plan->return_pct / 100;
        $reduction = (float) $plan->cost_reduction_pct / 100;

        // Biaya bulanan hari ini digelembungkan inflasi sampai usia pensiun.
        $costAtRetirement = (float) $plan->monthly_cost_now * (1 + $inflationMonthly) ** $monthsToRetirement;

        $scenarios = [];

        foreach ([1, 2, 3, 4] as $no) {
            $reduced = in_array($no, [2, 4], true);
            $perpetual = in_array($no, [3, 4], true);

            $pension = $costAtRetirement * ($reduced ? (1 - $reduction) : 1);

            if ($perpetual) {
                // Dana abadi: pokok tidak tersentuh, hidup dari hasil investasi.
                $corpus = $returnAnnual > 0 ? ($pension * 12) / $returnAnnual : 0.0;
            } else {
                // Dana habis: PV anuitas biaya pensiun selama masa pensiun.
                $corpus = $retirementMonths > 0
                    ? abs($this->calc->pv($returnMonthly, $retirementMonths, -$pension))
                    : 0.0;
            }

            $monthlySaving = null;

            if ($monthsToRetirement > 0 && $corpus > 0) {
                // Tabungan per bulan agar tabungan sekarang + setoran rutin mencapai corpus.
                $monthlySaving = abs($this->calc->pmt(
                    $returnMonthly,
                    $monthsToRetirement,
                    -(float) $plan->current_savings,
                    $corpus,
                ));

                // Tabungan sekarang saja sudah cukup.
                $fvSavings = abs($this->calc->fv($returnMonthly, $monthsToRetirement, 0, -(float) $plan->current_savings));
                if ($fvSavings >= $corpus) {
                    $monthlySaving = 0.0;
                }
            }

            $scenarios[] = [
                'no' => $no,
                'title' => match ($no) {
                    1 => 'Skenario 1 — Dana Habis',
                    2 => 'Skenario 2 — Dana Habis + Pengurangan Biaya',
                    3 => 'Skenario 3 — Dana Abadi',
                    4 => 'Skenario 4 — Dana Abadi + Pengurangan Biaya',
                },
                'description' => match ($no) {
                    1 => 'Uang pensiun diambil tiap bulan sampai habis tepat di ekspektasi umur maksimum.',
                    2 => 'Seperti skenario 1, dengan biaya bulanan pensiun berkurang '.pct($reduction).'.',
                    3 => 'Pokok dana tidak disentuh — biaya hidup pensiun dibiayai hasil investasinya (bisa diwariskan).',
                    4 => 'Seperti skenario 3, dengan biaya bulanan pensiun berkurang '.pct($reduction).'.',
                },
                'monthly_pension' => $pension,
                'corpus' => $corpus,
                'monthly_saving' => $monthlySaving,
            ];
        }

        return [
            'months_to_retirement' => $monthsToRetirement,
            'retirement_months' => $retirementMonths,
            'cost_at_retirement' => $costAtRetirement,
            'scenarios' => $scenarios,
        ];
    }
}

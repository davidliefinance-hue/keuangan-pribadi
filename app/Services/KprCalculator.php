<?php

namespace App\Services;

/**
 * Kalkulator kemampuan KPR ala workbook keuangan ("Beli Rumah Dengan KPR"):
 * cicilan maksimal sepertiga penghasilan, dikurangi cicilan berjalan,
 * lalu di-PV-kan untuk mendapat plafon pinjaman maksimal. DP bisa
 * ditentukan sebagai persentase harga rumah.
 */
class KprCalculator
{
    public function __construct(private readonly FinancialCalculator $calc) {}

    /**
     * @return array{
     *     max_installment: float, available_installment: float, max_loan: float,
     *     house_price: ?float, dp_percent: ?float, required_dp: ?float,
     *     actual_loan: ?float, actual_installment: ?float,
     *     min_dp: ?float, min_dp_percent: ?float, fits: ?bool
     * }
     */
    public function analyze(
        float $monthlyIncome,
        float $existingInstallment,
        int $tenorYears,
        float $annualRatePct,
        ?float $housePrice = null,
        ?float $dpPercent = null,
    ): array {
        $maxInstallment = $monthlyIncome / 3;
        $available = max($maxInstallment - $existingInstallment, 0.0);

        $monthlyRate = $this->calc->monthlyRate($annualRatePct / 100);
        $months = $tenorYears * 12;

        $maxLoan = $available > 0 && $months > 0
            ? abs($this->calc->pv($monthlyRate, $months, -$available))
            : 0.0;

        $result = [
            'max_installment' => $maxInstallment,
            'available_installment' => $available,
            'max_loan' => $maxLoan,
            'house_price' => $housePrice,
            'dp_percent' => $dpPercent,
            'required_dp' => null,
            'actual_loan' => null,
            'actual_installment' => null,
            'min_dp' => null,
            'min_dp_percent' => null,
            'fits' => null,
        ];

        if ($housePrice !== null && $housePrice > 0) {
            // DP minimal agar pokok KPR tidak melebihi plafon kemampuan.
            $minDp = max($housePrice - $maxLoan, 0.0);
            $result['min_dp'] = $minDp;
            $result['min_dp_percent'] = $housePrice > 0 ? $minDp / $housePrice * 100 : null;

            // DP dipakai: dari persentase input, atau default DP minimal.
            $dp = $dpPercent !== null
                ? $housePrice * $dpPercent / 100
                : $minDp;

            $loan = max($housePrice - $dp, 0.0);

            $result['required_dp'] = $dp;
            $result['actual_loan'] = $loan;
            $result['actual_installment'] = $loan > 0 && $months > 0
                ? abs($this->calc->pmt($monthlyRate, $months, -$loan))
                : 0.0;
            $result['fits'] = $result['actual_installment'] <= $available + 0.01;
        }

        return $result;
    }
}

<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Fungsi finansial dengan semantik identik Excel (FV, PV, PMT) — termasuk
 * konvensi tanda kas Excel: uang keluar negatif, uang masuk positif.
 * Rate bulanan memakai pembagian sederhana (tahunan/12) persis seperti
 * workbook keuangan, BUKAN konversi effective rate, agar angka aplikasi cocok
 * dengan Excel.
 */
class FinancialCalculator
{
    /**
     * Future Value — padanan Excel FV(rate, nper, pmt, [pv], [type]).
     */
    public function fv(float $rate, int $nper, float $pmt = 0.0, float $pv = 0.0, int $type = 0): float
    {
        $this->assertType($type);

        if ($rate == 0.0) {
            return -($pv + $pmt * $nper);
        }

        $factor = (1 + $rate) ** $nper;

        return -($pv * $factor + $pmt * (1 + $rate * $type) * ($factor - 1) / $rate);
    }

    /**
     * Present Value — padanan Excel PV(rate, nper, pmt, [fv], [type]).
     */
    public function pv(float $rate, int $nper, float $pmt = 0.0, float $fv = 0.0, int $type = 0): float
    {
        $this->assertType($type);

        if ($rate == 0.0) {
            return -($fv + $pmt * $nper);
        }

        $factor = (1 + $rate) ** $nper;

        return -($fv + $pmt * (1 + $rate * $type) * ($factor - 1) / $rate) / $factor;
    }

    /**
     * Payment — padanan Excel PMT(rate, nper, pv, [fv], [type]).
     */
    public function pmt(float $rate, int $nper, float $pv, float $fv = 0.0, int $type = 0): float
    {
        $this->assertType($type);

        if ($nper <= 0) {
            throw new InvalidArgumentException('nper harus lebih dari 0.');
        }

        if ($rate == 0.0) {
            return -($pv + $fv) / $nper;
        }

        $factor = (1 + $rate) ** $nper;

        return -($pv * $factor + $fv) * $rate / ((1 + $rate * $type) * ($factor - 1));
    }

    /**
     * Present value dari anuitas yang tumbuh (pembayaran pertama $firstPayment,
     * tumbuh $growthRate per periode selama $n periode, didiskonto $rate).
     * Dipakai untuk kebutuhan dana pensiun dengan biaya hidup yang terus
     * terinflasi selama masa pensiun.
     */
    public function pvGrowingAnnuity(float $rate, float $growthRate, int $n, float $firstPayment): float
    {
        if ($n <= 0) {
            return 0.0;
        }

        if (abs($rate - $growthRate) < 1e-12) {
            return $firstPayment * $n / (1 + $rate);
        }

        return $firstPayment / ($rate - $growthRate)
            * (1 - ((1 + $growthRate) / (1 + $rate)) ** $n);
    }

    /**
     * Rate bulanan standar: pembagian sederhana tahunan/12.
     */
    public function monthlyRate(float $annualRate): float
    {
        return $annualRate / 12;
    }

    private function assertType(int $type): void
    {
        if (! in_array($type, [0, 1], true)) {
            throw new InvalidArgumentException('type harus 0 (akhir periode) atau 1 (awal periode).');
        }
    }
}

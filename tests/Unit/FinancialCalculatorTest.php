<?php

namespace Tests\Unit;

use App\Services\FinancialCalculator;
use PHPUnit\Framework\TestCase;

/**
 * Nilai kebenaran diverifikasi terhadap fungsi FV/PV/PMT Excel —
 * kalkulator ini WAJIB menghasilkan angka yang sama dengan workbook keuangan.
 */
class FinancialCalculatorTest extends TestCase
{
    private FinancialCalculator $calc;

    protected function setUp(): void
    {
        $this->calc = new FinancialCalculator;
    }

    public function test_fv_menabung_bulanan(): void
    {
        // Excel: =FV(10%/12, 120, -1000000, 0) => 204.844.979,53
        $this->assertEqualsWithDelta(
            204_844_979.53,
            $this->calc->fv(0.10 / 12, 120, -1_000_000),
            1.0,
        );
    }

    public function test_fv_dengan_pokok_awal(): void
    {
        // Excel: =FV(6%/12, 60, 0, -50000000) => 67.442.507,63
        $this->assertEqualsWithDelta(
            67_442_507.63,
            $this->calc->fv(0.06 / 12, 60, 0, -50_000_000),
            1.0,
        );
    }

    public function test_pmt_cicilan_kpr(): void
    {
        // Excel: =PMT(10%/12, 240, -100000000) => 965.021,66 (pembulatan 2dp)
        $this->assertEqualsWithDelta(
            965_021.66,
            $this->calc->pmt(0.10 / 12, 240, -100_000_000),
            1.0,
        );
    }

    public function test_pmt_menuju_target_fv(): void
    {
        // Excel: =PMT(10%/12, 120, 0, -204844979.53) => 1.000.000
        $this->assertEqualsWithDelta(
            1_000_000.0,
            $this->calc->pmt(0.10 / 12, 120, 0, -204_844_979.53),
            1.0,
        );
    }

    public function test_pv_anuitas(): void
    {
        // Excel: =PV(8%/12, 180, -1000000) => 104.640.591,52
        $this->assertEqualsWithDelta(
            104_640_591.52,
            $this->calc->pv(0.08 / 12, 180, -1_000_000),
            1.0,
        );
    }

    public function test_pv_fv_pmt_round_trip(): void
    {
        $rate = 0.09 / 12;
        $n = 96;
        $target = 500_000_000.0;

        $pmt = $this->calc->pmt($rate, $n, 0, -$target);
        $fv = $this->calc->fv($rate, $n, -$pmt);

        $this->assertEqualsWithDelta($target, $fv, 0.01);
    }

    public function test_rate_nol(): void
    {
        $this->assertEqualsWithDelta(12_000_000.0, $this->calc->fv(0, 12, -1_000_000), 0.001);
        $this->assertEqualsWithDelta(-1_000_000.0, $this->calc->pmt(0, 12, 12_000_000), 0.001);
        $this->assertEqualsWithDelta(-12_000_000.0, $this->calc->pv(0, 12, 1_000_000), 0.001);
    }

    public function test_pv_growing_annuity_tanpa_pertumbuhan_sama_dengan_pv_biasa(): void
    {
        // Tanpa pertumbuhan, PV growing annuity == PV anuitas biasa (type 0).
        $pvBiasa = -$this->calc->pv(0.10 / 12, 240, 5_000_000);
        $pvGrowing = $this->calc->pvGrowingAnnuity(0.10 / 12, 0.0, 240, 5_000_000);

        $this->assertEqualsWithDelta($pvBiasa, $pvGrowing, 1.0);
    }

    public function test_pv_growing_annuity_rate_sama_dengan_growth(): void
    {
        // Saat rate == growth: PV = pembayaran × n / (1+rate)
        $this->assertEqualsWithDelta(
            5_000_000 * 240 / (1 + 0.005),
            $this->calc->pvGrowingAnnuity(0.005, 0.005, 240, 5_000_000),
            1.0,
        );
    }
}

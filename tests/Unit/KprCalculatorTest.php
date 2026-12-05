<?php

namespace Tests\Unit;

use App\Services\FinancialCalculator;
use App\Services\KprCalculator;
use PHPUnit\Framework\TestCase;

class KprCalculatorTest extends TestCase
{
    private KprCalculator $calc;

    protected function setUp(): void
    {
        $this->calc = new KprCalculator(new FinancialCalculator);
    }

    public function test_plafon_dari_sepertiga_gaji(): void
    {
        // Income 15jt → cicilan maks 5jt; berjalan 3jt → sisa 2jt;
        // PV(6%/12, 180, -2jt) ≈ 237.007.030
        $result = $this->calc->analyze(15_000_000, 3_000_000, 15, 6);

        $this->assertEqualsWithDelta(5_000_000, $result['max_installment'], 0.01);
        $this->assertEqualsWithDelta(2_000_000, $result['available_installment'], 0.01);
        $this->assertEqualsWithDelta(237_007_030, $result['max_loan'], 100);
    }

    public function test_dp_persen_menghitung_pinjaman_dan_cicilan(): void
    {
        // Harga 500jt, DP 20% → DP 100jt, pokok 400jt;
        // cicilan = PMT(6%/12, 180, -400jt) ≈ 3.375.427
        $result = $this->calc->analyze(30_000_000, 0, 15, 6, 500_000_000, 20);

        $this->assertEqualsWithDelta(100_000_000, $result['required_dp'], 0.01);
        $this->assertEqualsWithDelta(400_000_000, $result['actual_loan'], 0.01);
        $this->assertEqualsWithDelta(3_375_427, $result['actual_installment'], 1.0);

        // Kemampuan 10jt/bln → cicilan 3,37jt masuk kemampuan.
        $this->assertTrue($result['fits']);
    }

    public function test_dp_terlalu_kecil_terdeteksi_tidak_mampu(): void
    {
        // Income 20jt, berjalan 4,5jt → sisa 2,17jt; rumah 2,5 M DP 20% →
        // pokok 2 M, cicilan jauh melebihi kemampuan.
        $result = $this->calc->analyze(20_000_000, 4_500_000, 10, 6, 2_500_000_000, 20);

        $this->assertFalse($result['fits']);
        $this->assertGreaterThan($result['available_installment'], $result['actual_installment']);

        // Saran DP minimal = harga − plafon; persennya konsisten.
        $this->assertEqualsWithDelta(
            2_500_000_000 - $result['max_loan'],
            $result['min_dp'],
            0.01,
        );
        $this->assertEqualsWithDelta(
            $result['min_dp'] / 2_500_000_000 * 100,
            $result['min_dp_percent'],
            0.001,
        );
    }

    public function test_tanpa_dp_memakai_dp_minimal(): void
    {
        $result = $this->calc->analyze(20_000_000, 4_500_000, 10, 6, 2_500_000_000);

        $this->assertEqualsWithDelta($result['min_dp'], $result['required_dp'], 0.01);
        $this->assertTrue($result['fits']);
    }
}

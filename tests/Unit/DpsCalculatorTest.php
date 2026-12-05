<?php

namespace Tests\Unit;

use App\Models\DpsPlan;
use App\Services\DpsCalculator;
use App\Services\FinancialCalculator;
use PHPUnit\Framework\TestCase;

class DpsCalculatorTest extends TestCase
{
    private DpsCalculator $calc;

    protected function setUp(): void
    {
        $this->calc = new DpsCalculator(new FinancialCalculator);
    }

    private function makePlan(array $overrides = []): DpsPlan
    {
        $plan = new DpsPlan;
        $plan->forceFill(array_merge([
            'monthly_cost_now' => 5_000_000,
            'current_age' => 30,
            'retirement_age' => 55,
            'life_expectancy' => 75,
            'current_savings' => 50_000_000,
            'inflation_pct' => 6,
            'return_pct' => 10,
            'cost_reduction_pct' => 20,
        ], $overrides));

        return $plan;
    }

    public function test_derivasi_periode_dan_biaya_pensiun(): void
    {
        $result = $this->calc->analyze($this->makePlan());

        $this->assertSame(300, $result['months_to_retirement']);
        $this->assertSame(240, $result['retirement_months']);

        // 5jt × (1 + 6%/12)^300 — Excel: 22.324.319 (±0,1%)
        $this->assertEqualsWithDelta(22_323_000_000 / 1000, $result['cost_at_retirement'], 25_000);
    }

    public function test_skenario_1_corpus_pv_anuitas(): void
    {
        $result = $this->calc->analyze($this->makePlan());
        $s1 = $result['scenarios'][0];

        // Corpus = PV(10%/12, 240, -biaya_pensiun) ≈ Rp 2,313 M (±0,5%)
        $this->assertEqualsWithDelta(2_313_000_000, $s1['corpus'], 12_000_000);
        $this->assertGreaterThan(0, $s1['monthly_saving']);
    }

    public function test_skenario_2_biaya_berkurang_20_persen(): void
    {
        $result = $this->calc->analyze($this->makePlan());
        [$s1, $s2] = $result['scenarios'];

        $this->assertEqualsWithDelta($s1['monthly_pension'] * 0.8, $s2['monthly_pension'], 1.0);
        $this->assertEqualsWithDelta($s1['corpus'] * 0.8, $s2['corpus'], 1.0);
        $this->assertLessThan($s1['monthly_saving'], $s2['monthly_saving']);
    }

    public function test_skenario_3_dana_abadi(): void
    {
        $result = $this->calc->analyze($this->makePlan());
        $s3 = $result['scenarios'][2];

        // Corpus abadi = biaya tahunan / return tahunan
        $this->assertEqualsWithDelta($s3['monthly_pension'] * 12 / 0.10, $s3['corpus'], 1.0);

        // Dana abadi selalu lebih besar dari dana habis
        $this->assertGreaterThan($result['scenarios'][0]['corpus'], $s3['corpus']);
    }

    public function test_round_trip_tabungan_mencapai_corpus(): void
    {
        $plan = $this->makePlan();
        $result = $this->calc->analyze($plan);
        $s1 = $result['scenarios'][0];

        // FV(tabungan sekarang) + FV(setoran bulanan) harus == corpus
        $fc = new FinancialCalculator;
        $r = $fc->monthlyRate(0.10);
        $fv = $fc->fv($r, 300, -$s1['monthly_saving'], -50_000_000);

        $this->assertEqualsWithDelta($s1['corpus'], $fv, 1.0);
    }

    public function test_tabungan_lebih_banyak_mengurangi_setoran(): void
    {
        $sedikit = $this->calc->analyze($this->makePlan(['current_savings' => 0]));
        $banyak = $this->calc->analyze($this->makePlan(['current_savings' => 500_000_000]));

        $this->assertLessThan(
            $sedikit['scenarios'][0]['monthly_saving'],
            $banyak['scenarios'][0]['monthly_saving'],
        );
    }

    public function test_tabungan_sudah_cukup_setoran_nol(): void
    {
        $result = $this->calc->analyze($this->makePlan(['current_savings' => 10_000_000_000]));

        $this->assertSame(0.0, $result['scenarios'][0]['monthly_saving']);
    }
}

<?php

namespace Tests\Unit;

use App\Models\Child;
use App\Models\DpaLevel;
use App\Models\DpaPlan;
use App\Services\DpaCalculator;
use App\Services\FinancialCalculator;
use Illuminate\Support\Collection;
use Tests\TestCase;

class DpaCalculatorTest extends TestCase
{
    private DpaCalculator $calc;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calc = new DpaCalculator(new FinancialCalculator);
    }

    /**
     * @param  array<int, array{level: string, entry: int, uang: float, asuransi?: float}>  $levels
     */
    private function makePlan(int $childAgeMonths, array $levels, array $overrides = []): DpaPlan
    {
        $child = new Child;
        $child->forceFill(['name' => 'Tes', 'birth_date' => now()->subMonths($childAgeMonths), 'tk_entry_age_years' => 5]);

        $plan = new DpaPlan;
        $plan->forceFill(array_merge([
            'inflation_pct' => 8,
            'return_short_pct' => 4,
            'return_medium_pct' => 6,
            'return_long_pct' => 10,
            'months_ahead_ready' => 6,
            'existing_fund' => 0,
        ], $overrides));

        $plan->setRelation('child', $child);
        $plan->setRelation('levels', new Collection(array_map(function ($def) {
            $level = new DpaLevel;
            $level->forceFill([
                'level' => $def['level'],
                'entry_age_years' => $def['entry'],
                'uang_pangkal' => $def['uang'],
                'insurance_value' => $def['asuransi'] ?? 0,
            ]);

            return $level;
        }, $levels)));

        return $plan;
    }

    public function test_periode_dan_biaya_masa_depan(): void
    {
        // Anak 4 tahun (48 bln), masuk SD umur 6 → 24 bln lagi, bayar 6 bln di depan → 18 bln.
        $plan = $this->makePlan(48, [['level' => 'sd', 'entry' => 6, 'uang' => 35_000_000]]);
        $row = $this->calc->analyze($plan)['levels'][0];

        $this->assertSame(24, $row['months_to_entry']);
        $this->assertSame(18, $row['months_to_pay']);

        // 35jt × 1.08^1.5
        $this->assertEqualsWithDelta(35_000_000 * 1.08 ** 1.5, $row['future_cost'], 1.0);
    }

    public function test_pemilihan_horizon_dan_produk(): void
    {
        $plan = $this->makePlan(0, [
            ['level' => 'tk', 'entry' => 1, 'uang' => 1_000_000],   // 12−6=6 bln → short
            ['level' => 'sd', 'entry' => 4, 'uang' => 1_000_000],   // 48−6=42 bln → medium
            ['level' => 'smp', 'entry' => 12, 'uang' => 1_000_000], // 144−6=138 bln → long
        ]);

        $rows = collect($this->calc->analyze($plan)['levels'])->keyBy('level');

        $this->assertSame('short', $rows['tk']['horizon']);
        $this->assertSame('RD Pasar Uang', $rows['tk']['product']);
        $this->assertSame('medium', $rows['sd']['horizon']);
        $this->assertSame('long', $rows['smp']['horizon']);
        $this->assertSame(10.0, $rows['smp']['return_pct']);
    }

    public function test_cicilan_pmt_awal_periode(): void
    {
        $plan = $this->makePlan(48, [['level' => 'sd', 'entry' => 6, 'uang' => 35_000_000]]);
        $row = $this->calc->analyze($plan)['levels'][0];

        // Pembanding independen: PMT type-1 manual.
        $fc = new FinancialCalculator;
        $expected = abs($fc->pmt(0.04 / 12, 18, 0, -$row['net_cost'], 1));

        $this->assertEqualsWithDelta($expected, $row['monthly_installment'], 0.01);
        $this->assertSame(18, $row['installment_count']);
    }

    public function test_asuransi_pendidikan_mengurangi_kebutuhan(): void
    {
        $tanpa = $this->calc->analyze(
            $this->makePlan(48, [['level' => 'sd', 'entry' => 6, 'uang' => 35_000_000]])
        )['levels'][0];

        $dengan = $this->calc->analyze(
            $this->makePlan(48, [['level' => 'sd', 'entry' => 6, 'uang' => 35_000_000, 'asuransi' => 10_000_000]])
        )['levels'][0];

        $this->assertEqualsWithDelta($tanpa['net_cost'] - 10_000_000, $dengan['net_cost'], 1.0);
        $this->assertLessThan($tanpa['monthly_installment'], $dengan['monthly_installment']);
    }

    public function test_waterfall_dana_existing_ke_jenjang_terdekat_dulu(): void
    {
        // Dana existing cukup menutup penuh PV jenjang terdekat (TK) dan sebagian SD.
        $plan = $this->makePlan(48, [
            ['level' => 'tk', 'entry' => 5, 'uang' => 10_000_000],
            ['level' => 'sd', 'entry' => 6, 'uang' => 35_000_000],
        ], ['existing_fund' => 12_000_000]);

        $result = $this->calc->analyze($plan);
        $rows = collect($result['levels'])->keyBy('level');

        // TK jatuh tempo lebih dulu → dialokasikan lebih dulu dan lunas.
        $this->assertEqualsWithDelta(0.0, $rows['tk']['remaining_need'], 0.01);
        $this->assertSame(0.0, $rows['tk']['monthly_installment']);

        // Sisa dana masuk SD — cicilan SD lebih kecil daripada tanpa dana existing.
        $tanpaDana = $this->calc->analyze($this->makePlan(48, [
            ['level' => 'tk', 'entry' => 5, 'uang' => 10_000_000],
            ['level' => 'sd', 'entry' => 6, 'uang' => 35_000_000],
        ]));
        $sdTanpa = collect($tanpaDana['levels'])->keyBy('level')['sd'];

        $this->assertGreaterThan(0, $rows['sd']['allocated_fund']);
        $this->assertLessThan($sdTanpa['monthly_installment'], $rows['sd']['monthly_installment']);

        $this->assertEqualsWithDelta(0.0, $result['fund_left'], 0.01);
    }

    public function test_jenjang_jatuh_tempo_dibayar_sekarang(): void
    {
        // Anak 5 tahun, masuk TK umur 5 → 0 bulan → harus dibayar sekarang.
        $plan = $this->makePlan(60, [['level' => 'tk', 'entry' => 5, 'uang' => 32_000_000]]);
        $row = $this->calc->analyze($plan)['levels'][0];

        $this->assertSame(0, $row['months_to_pay']);
        $this->assertEqualsWithDelta(32_000_000, $row['monthly_installment'], 1.0);
    }

    public function test_jenjang_tanpa_uang_pangkal_dilewati(): void
    {
        $plan = $this->makePlan(48, [
            ['level' => 'sd', 'entry' => 6, 'uang' => 35_000_000],
            ['level' => 's2', 'entry' => 22, 'uang' => 0],
        ]);

        $this->assertCount(1, $this->calc->analyze($plan)['levels']);
    }

    public function test_total_konsisten(): void
    {
        $plan = $this->makePlan(24, [
            ['level' => 'tk', 'entry' => 5, 'uang' => 32_000_000],
            ['level' => 'sd', 'entry' => 6, 'uang' => 35_000_000],
            ['level' => 'smp', 'entry' => 12, 'uang' => 40_000_000],
        ]);

        $result = $this->calc->analyze($plan);

        $this->assertEqualsWithDelta(
            array_sum(array_column($result['levels'], 'monthly_installment')),
            $result['totals']['monthly_installment'],
            0.01,
        );
        $this->assertEqualsWithDelta(107_000_000, $result['totals']['uang_pangkal'], 1.0);
    }
}

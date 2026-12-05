<?php

namespace Tests\Unit;

use App\Services\FinancialHealthService;
use PHPUnit\Framework\TestCase;

class FinancialHealthServiceTest extends TestCase
{
    private FinancialHealthService $service;

    protected function setUp(): void
    {
        $this->service = new FinancialHealthService;
    }

    private function report(array $totalOverrides = [], array $groups = []): array
    {
        return [
            'totals' => array_merge([
                'income_budget' => 20_000_000, 'income_actual' => 20_000_000,
                'expense_budget' => 10_000_000, 'expense_actual' => 10_000_000,
                'debt_budget' => 3_000_000, 'debt_actual' => 3_000_000,
                'investment_budget' => 3_000_000, 'investment_actual' => 3_000_000,
                'outflow_budget' => 16_000_000, 'outflow_actual' => 16_000_000,
                'balance_budget' => 4_000_000, 'balance_actual' => 4_000_000,
            ], $totalOverrides),
            'groups' => collect($groups),
        ];
    }

    private function titles(array $warnings): array
    {
        return array_column($warnings, 'title');
    }

    public function test_keuangan_sehat_tanpa_peringatan(): void
    {
        $this->assertSame([], $this->service->analyze($this->report()));
    }

    public function test_tanpa_aktivitas_tidak_dinilai(): void
    {
        $report = $this->report([
            'income_budget' => 0, 'income_actual' => 0,
            'expense_actual' => 0, 'debt_actual' => 0, 'investment_actual' => 0,
            'outflow_budget' => 0, 'outflow_actual' => 0,
        ]);

        $this->assertSame([], $this->service->analyze($report));
    }

    public function test_defisit_terdeteksi(): void
    {
        $warnings = $this->service->analyze($this->report([
            'income_actual' => 10_000_000,
            'outflow_actual' => 16_000_000,
        ]));

        $this->assertContains('Defisit — pengeluaran melebihi pemasukan', $this->titles($warnings));
        $this->assertSame('danger', $warnings[0]['severity']);
    }

    public function test_pengeluaran_melebihi_anggaran(): void
    {
        $warnings = $this->service->analyze($this->report([
            'outflow_actual' => 18_000_000, // anggaran 16jt
        ]));

        $this->assertContains('Pengeluaran melebihi anggaran', $this->titles($warnings));
    }

    public function test_pemasukan_di_bawah_rencana(): void
    {
        $warnings = $this->service->analyze($this->report([
            'income_actual' => 15_000_000, // rencana 20jt
        ]));

        $this->assertContains('Pemasukan di bawah rencana', $this->titles($warnings));
    }

    public function test_tanpa_alokasi_investasi(): void
    {
        $warnings = $this->service->analyze($this->report([
            'investment_actual' => 0,
            'outflow_actual' => 13_000_000,
        ]));

        $this->assertContains('Tidak ada alokasi menabung / investasi', $this->titles($warnings));
    }

    public function test_investasi_di_bawah_target_10_persen(): void
    {
        $warnings = $this->service->analyze($this->report([
            'investment_actual' => 1_000_000, // 5% dari 20jt
            'outflow_actual' => 14_000_000,
        ]));

        $this->assertContains('Alokasi investasi di bawah target', $this->titles($warnings));
    }

    public function test_rasio_utang_dan_biaya_hidup(): void
    {
        $warnings = $this->service->analyze($this->report([
            'debt_actual' => 7_000_000,     // 35% > 30%
            'expense_actual' => 13_000_000, // 65% > 60%
            'outflow_actual' => 23_000_000,
        ]));

        $titles = $this->titles($warnings);
        $this->assertContains('Cicilan utang melebihi batas aman', $titles);
        $this->assertContains('Kebutuhan hidup riil terlalu besar', $titles);
    }

    public function test_pos_jebol_anggaran_maksimal_tiga_terbesar(): void
    {
        $groups = [
            ['name' => 'Makanan', 'budget' => 2_000_000, 'actual' => 3_500_000],
            ['name' => 'Transportasi', 'budget' => 1_000_000, 'actual' => 1_100_000],
            ['name' => 'Hiburan', 'budget' => 500_000, 'actual' => 2_000_000],
            ['name' => 'Anak', 'budget' => 1_000_000, 'actual' => 1_200_000],
            ['name' => 'Rumah', 'budget' => 1_000_000, 'actual' => 900_000], // tidak jebol
        ];

        $warnings = $this->service->analyze($this->report([], $groups));
        $posWarning = collect($warnings)->firstWhere('title', 'Pos yang jebol anggaran');

        $this->assertNotNull($posWarning);
        // Tiga terbesar: Makanan (+1,5jt), Hiburan (+1,5jt), Anak (+200rb) — Transportasi (+100rb) terpotong.
        $this->assertStringContainsString('Makanan', $posWarning['message']);
        $this->assertStringContainsString('Hiburan', $posWarning['message']);
        $this->assertStringNotContainsString('Transportasi', $posWarning['message']);
        $this->assertStringNotContainsString('Rumah', $posWarning['message']);
    }
}

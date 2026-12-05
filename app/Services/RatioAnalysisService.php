<?php

namespace App\Services;

/**
 * Analisa rasio keuangan bulanan ala ringkasan anggaran workbook keuangan:
 * cicilan utang, investasi, kebutuhan hidup riil, dan rasio menabung
 * terhadap pemasukan — lengkap dengan verdict bahasa Indonesia.
 */
class RatioAnalysisService
{
    /**
     * @param  array<string, float>  $totals  hasil BudgetReportService::monthReport()['totals']
     * @return array<int, array<string, mixed>>
     */
    public function analyze(array $totals): array
    {
        $income = $totals['income_actual'];
        $ratios = [];

        $debtRatio = $income > 0 ? $totals['debt_actual'] / $income : null;
        $ratios[] = [
            'label' => 'Rasio Cicilan Utang',
            'formula' => 'Total cicilan utang ÷ pemasukan',
            'value' => $debtRatio,
            'target' => 'Maksimal 30% dari pemasukan',
            'status' => $debtRatio === null ? 'na' : ($debtRatio <= 0.30 ? 'ok' : ($debtRatio <= 0.35 ? 'warn' : 'danger')),
            'advice' => $debtRatio !== null && $debtRatio > 0.30
                ? 'Cicilan melebihi batas sehat — hindari utang konsumtif baru dan prioritaskan pelunasan.'
                : 'Cicilan masih dalam batas aman.',
        ];

        $investRatio = $income > 0 ? $totals['investment_actual'] / $income : null;
        $ratios[] = [
            'label' => 'Rasio Investasi',
            'formula' => 'Total investasi ÷ pemasukan',
            'value' => $investRatio,
            'target' => 'Minimal 10% dari pemasukan',
            'status' => $investRatio === null ? 'na' : ($investRatio >= 0.10 ? 'ok' : 'warn'),
            'advice' => $investRatio !== null && $investRatio < 0.10
                ? 'Porsi investasi belum mencapai 10% — sisihkan investasi di awal bulan (pay yourself first).'
                : 'Porsi investasi sudah memenuhi target.',
        ];

        $livingRatio = $income > 0 ? $totals['expense_actual'] / $income : null;
        $ratios[] = [
            'label' => 'Kebutuhan Hidup Riil',
            'formula' => 'Pengeluaran hidup (tanpa utang & investasi) ÷ pemasukan',
            'value' => $livingRatio,
            'target' => 'Idealnya maksimal 60% dari pemasukan',
            'status' => $livingRatio === null ? 'na' : ($livingRatio <= 0.60 ? 'ok' : ($livingRatio <= 0.75 ? 'warn' : 'danger')),
            'advice' => $livingRatio !== null && $livingRatio > 0.60
                ? 'Biaya hidup tergolong besar — cek pos pengeluaran terbesar di laporan anggaran vs aktual.'
                : 'Biaya hidup masih proporsional.',
        ];

        $saldoRatio = $income > 0 ? $totals['balance_actual'] / $income : null;
        $ratios[] = [
            'label' => 'Saldo / Rasio Menabung',
            'formula' => '(Pemasukan − seluruh pengeluaran) ÷ pemasukan',
            'value' => $saldoRatio,
            'target' => 'Saldo positif setiap bulan',
            'status' => $saldoRatio === null ? 'na' : ($saldoRatio >= 0 ? 'ok' : 'danger'),
            'advice' => $saldoRatio !== null && $saldoRatio < 0
                ? 'Pengeluaran melebihi pemasukan (besar pasak daripada tiang) — evaluasi pos WANT di Tujuan Keuangan.'
                : 'Arus kas bulan ini surplus.',
        ];

        return $ratios;
    }
}

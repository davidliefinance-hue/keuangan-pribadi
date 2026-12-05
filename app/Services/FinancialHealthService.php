<?php

namespace App\Services;

/**
 * Deteksi kondisi yang mengganggu kestabilan keuangan pada satu periode,
 * berbasis laporan BudgetReportService (totals + groups):
 * defisit, realisasi jebol anggaran, pemasukan di bawah rencana, tidak ada
 * alokasi menabung/investasi, rasio utang & biaya hidup tidak sehat, serta
 * pos-pos yang paling melebihi anggarannya.
 */
class FinancialHealthService
{
    /** Target rasio standar. */
    private const TARGET_INVESTMENT_RATIO = 0.10;

    private const MAX_DEBT_RATIO = 0.30;

    private const MAX_LIVING_RATIO = 0.60;

    /**
     * @param  array{totals: array<string, float>, groups: \Illuminate\Support\Collection}  $report
     * @return array<int, array{severity: string, title: string, message: string}>
     */
    public function analyze(array $report): array
    {
        $t = $report['totals'];
        $income = (float) $t['income_actual'];
        $warnings = [];

        $hasActivity = $income > 0 || $t['outflow_actual'] > 0;

        if (! $hasActivity) {
            return []; // belum ada transaksi — tidak ada yang bisa dinilai
        }

        // 1. Defisit: pengeluaran > pemasukan.
        if ($t['outflow_actual'] > $income) {
            $warnings[] = [
                'severity' => 'danger',
                'title' => 'Defisit — pengeluaran melebihi pemasukan',
                'message' => 'Total pengeluaran '.rupiah($t['outflow_actual']).' lebih besar daripada pemasukan '
                    .rupiah($income).' (defisit '.rupiah($t['outflow_actual'] - $income).'). Besar pasak daripada tiang — tinjau pos WANT dan tunda belanja konsumtif.',
            ];
        }

        // 2. Realisasi pengeluaran melebihi anggarannya.
        if ($t['outflow_budget'] > 0 && $t['outflow_actual'] > $t['outflow_budget']) {
            $over = $t['outflow_actual'] - $t['outflow_budget'];
            $warnings[] = [
                'severity' => 'warn',
                'title' => 'Pengeluaran melebihi anggaran',
                'message' => 'Realisasi pengeluaran '.rupiah($t['outflow_actual']).' melampaui anggaran '
                    .rupiah($t['outflow_budget']).' — kelebihan '.rupiah($over)
                    .' ('.pct($over / $t['outflow_budget']).' di atas rencana).',
            ];
        }

        // 3. Pemasukan di bawah anggaran/rencana.
        if ($t['income_budget'] > 0 && $income < $t['income_budget']) {
            $short = $t['income_budget'] - $income;
            $warnings[] = [
                'severity' => 'warn',
                'title' => 'Pemasukan di bawah rencana',
                'message' => 'Pemasukan baru '.rupiah($income).' dari rencana '.rupiah($t['income_budget'])
                    .' — kurang '.rupiah($short).'. Pastikan seluruh pemasukan sudah dicatat, atau sesuaikan anggaran pengeluaran.',
            ];
        }

        // 4. Alokasi menabung/investasi.
        if ($income > 0) {
            $investRatio = $t['investment_actual'] / $income;

            if ($t['investment_actual'] <= 0) {
                $warnings[] = [
                    'severity' => 'danger',
                    'title' => 'Tidak ada alokasi menabung / investasi',
                    'message' => 'Pada periode ini tidak ada dana yang disisihkan ke pos Investasi. Prinsip dasar: bayar dirimu dulu — sisihkan minimal '
                        .pct(self::TARGET_INVESTMENT_RATIO).' pemasukan di awal bulan.',
                ];
            } elseif ($investRatio < self::TARGET_INVESTMENT_RATIO) {
                $warnings[] = [
                    'severity' => 'warn',
                    'title' => 'Alokasi investasi di bawah target',
                    'message' => 'Investasi baru '.pct($investRatio).' dari pemasukan — di bawah target minimal '
                        .pct(self::TARGET_INVESTMENT_RATIO).' ('.rupiah($income * self::TARGET_INVESTMENT_RATIO).').',
                ];
            }
        }

        // 5. Rasio cicilan utang.
        if ($income > 0 && $t['debt_actual'] / $income > self::MAX_DEBT_RATIO) {
            $warnings[] = [
                'severity' => 'danger',
                'title' => 'Cicilan utang melebihi batas aman',
                'message' => 'Rasio cicilan utang '.pct($t['debt_actual'] / $income).' dari pemasukan — melebihi batas sehat '
                    .pct(self::MAX_DEBT_RATIO).'. Hindari utang baru dan prioritaskan pelunasan.',
            ];
        }

        // 6. Kebutuhan hidup riil terlalu besar.
        if ($income > 0 && $t['expense_actual'] / $income > self::MAX_LIVING_RATIO) {
            $warnings[] = [
                'severity' => 'warn',
                'title' => 'Kebutuhan hidup riil terlalu besar',
                'message' => 'Biaya hidup (tanpa utang & investasi) memakan '.pct($t['expense_actual'] / $income)
                    .' pemasukan — idealnya maksimal '.pct(self::MAX_LIVING_RATIO).'. Cek pos terbesar di laporan anggaran vs aktual.',
            ];
        }

        // 7. Pos-pos yang paling melebihi anggarannya (maks 3).
        $overGroups = collect($report['groups'])
            ->filter(fn ($g) => $g['budget'] > 0 && $g['actual'] > $g['budget'])
            ->map(fn ($g) => ['name' => $g['name'], 'over' => (float) ($g['actual'] - $g['budget'])])
            ->sortByDesc('over')
            ->take(3)
            ->values();

        if ($overGroups->isNotEmpty()) {
            $daftar = $overGroups
                ->map(fn ($g) => $g['name'].' (+'.rupiah($g['over']).')')
                ->implode(', ');

            $warnings[] = [
                'severity' => 'warn',
                'title' => 'Pos yang jebol anggaran',
                'message' => 'Pos dengan realisasi paling melebihi anggarannya: '.$daftar.'.',
            ];
        }

        return $warnings;
    }
}

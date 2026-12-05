<?php

namespace App\Services\Ai;

use App\Models\AiPendingTransaction;
use App\Models\Category;
use App\Models\CheckupSession;
use App\Models\FamilyProfile;
use App\Models\FinancialGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BudgetReportService;
use App\Services\DpaCalculator;
use App\Services\DpsCalculator;
use App\Services\FinancialHealthService;
use App\Services\GoalCalculator;
use App\Services\NeracaService;
use App\Services\RatioAnalysisService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Jembatan antara model AI dan data keuangan user.
 *
 * KEAMANAN: tidak ada satu pun tool yang menerima identitas user dari model.
 * Pemilik data ditetapkan server-side lewat runAs(), sehingga global scope
 * BelongsToUser yang menentukan baris mana yang terbaca — model tidak punya
 * cara untuk menjangkau data akun lain.
 */
class FinancialToolset
{
    public function __construct(
        private readonly BudgetReportService $budgetReport,
        private readonly RatioAnalysisService $ratioAnalysis,
        private readonly FinancialHealthService $health,
        private readonly NeracaService $neraca,
        private readonly GoalCalculator $goalCalculator,
        private readonly DpsCalculator $dpsCalculator,
        private readonly DpaCalculator $dpaCalculator,
    ) {}

    /**
     * Definisi tool dalam format JSON Schema Anthropic.
     *
     * @return array<int, array<string, mixed>>
     */
    public function definitions(): array
    {
        $tahun = ['type' => 'integer', 'description' => 'Tahun, contoh 2026.'];
        $bulan = ['type' => 'integer', 'description' => 'Bulan 1-12.'];

        return [
            [
                'name' => 'ringkasan_bulanan',
                'description' => 'Ringkasan keuangan satu bulan: total pemasukan, pengeluaran hidup, cicilan utang, investasi, saldo, empat rasio kesehatan (cicilan utang, investasi, kebutuhan hidup, menabung), dan daftar peringatan otomatis. Panggil ini lebih dulu untuk hampir semua pertanyaan tentang kondisi keuangan bulanan — hasilnya sudah mencakup rasio dan peringatan sehingga tidak perlu tool lain untuk gambaran umum.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => ['tahun' => $tahun, 'bulan' => $bulan],
                    'required' => ['tahun', 'bulan'],
                ],
            ],
            [
                'name' => 'anggaran_vs_aktual',
                'description' => 'Rincian per pos pengeluaran untuk satu bulan: anggaran, realisasi, selisih, dan persentase terpakai. Panggil ini ketika user menanyakan pos mana yang boros, jebol anggaran, atau minta rincian di balik angka total.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => ['tahun' => $tahun, 'bulan' => $bulan],
                    'required' => ['tahun', 'bulan'],
                ],
            ],
            [
                'name' => 'daftar_transaksi',
                'description' => 'Daftar transaksi pada rentang tanggal, boleh disaring per kategori. Panggil ini ketika user menanyakan transaksi spesifik ("beli apa saja bulan ini?"), atau untuk menemukan penyebab suatu pos membengkak setelah melihat anggaran_vs_aktual.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'dari' => ['type' => 'string', 'description' => 'Tanggal awal, format YYYY-MM-DD.'],
                        'sampai' => ['type' => 'string', 'description' => 'Tanggal akhir, format YYYY-MM-DD.'],
                        'kategori_id' => ['type' => 'integer', 'description' => 'Opsional: batasi ke satu kategori (id dari daftar_kategori).'],
                        'limit' => ['type' => 'integer', 'description' => 'Maksimal baris, default 50, maksimum 200.'],
                    ],
                    'required' => ['dari', 'sampai'],
                ],
            ],
            [
                'name' => 'tren_bulanan',
                'description' => 'Pemasukan, pengeluaran, dan saldo untuk 12 bulan dalam satu tahun. Panggil ini untuk pertanyaan tentang pola, tren, perbandingan antar bulan, atau bulan terboros/terhemat.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => ['tahun' => $tahun],
                    'required' => ['tahun'],
                ],
            ],
            [
                'name' => 'neraca_kekayaan',
                'description' => 'Potret kekayaan bersih dari check-up tahunan: aset likuid, aset produktif, aset pakai, total kewajiban, kekayaan bersih, dan hasil health check terhadap target usia. Panggil ini untuk pertanyaan tentang kekayaan, aset, utang total, atau kesiapan finansial jangka panjang.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => ['tahun' => $tahun],
                    'required' => ['tahun'],
                ],
            ],
            [
                'name' => 'tujuan_keuangan',
                'description' => 'Semua tujuan keuangan user beserta nilai masa depan setelah inflasi, dana yang sudah terkumpul, dan cicilan investasi bulanan yang dibutuhkan. Panggil ini untuk pertanyaan tentang rencana, impian, target, atau kemampuan membeli sesuatu.',
                'input_schema' => ['type' => 'object', 'properties' => (object) [], 'required' => []],
            ],
            [
                'name' => 'rencana_pensiun_pendidikan',
                'description' => 'Hasil kalkulator dana pensiun (4 skenario) dan dana pendidikan tiap anak (per jenjang TK sampai S1) dari check-up tahun tersebut. Panggil ini untuk pertanyaan tentang pensiun, hari tua, biaya sekolah, atau kuliah anak.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => ['tahun' => $tahun],
                    'required' => ['tahun'],
                ],
            ],
            [
                'name' => 'daftar_kategori',
                'description' => 'Daftar pos dan sub-pos keuangan milik user beserta id-nya. WAJIB dipanggil sebelum catat_transaksi untuk mendapatkan kategori_id yang benar; jangan pernah menebak id.',
                'input_schema' => ['type' => 'object', 'properties' => (object) [], 'required' => []],
            ],
            [
                'name' => 'catat_transaksi',
                'description' => 'Mengajukan pencatatan satu transaksi baru. PENTING: tool ini TIDAK langsung menyimpan — transaksi hanya diajukan dan user harus menekan tombol konfirmasi. Karena itu jangan pernah mengatakan transaksi "sudah tersimpan"; katakan bahwa Anda sudah menyiapkannya dan menunggu konfirmasi user. Panggil daftar_kategori lebih dulu untuk memastikan kategori_id-nya tepat.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'tanggal' => ['type' => 'string', 'description' => 'Tanggal transaksi, format YYYY-MM-DD.'],
                        'kategori_id' => ['type' => 'integer', 'description' => 'Id sub-pos dari daftar_kategori (bukan pos induk).'],
                        'nominal' => ['type' => 'number', 'description' => 'Nominal dalam Rupiah penuh, tanpa titik. Contoh: 150000.'],
                        'catatan' => ['type' => 'string', 'description' => 'Keterangan singkat, opsional.'],
                    ],
                    'required' => ['tanggal', 'kategori_id', 'nominal'],
                ],
            ],
        ];
    }

    /**
     * Jalankan sebuah tool atas nama user tertentu.
     *
     * @return array<string, mixed>
     */
    public function execute(User $user, string $name, array $input): array
    {
        return $this->runAs($user, function () use ($user, $name, $input) {
            return match ($name) {
                'ringkasan_bulanan' => $this->ringkasanBulanan($input),
                'anggaran_vs_aktual' => $this->anggaranVsAktual($input),
                'daftar_transaksi' => $this->daftarTransaksi($input),
                'tren_bulanan' => $this->trenBulanan($input),
                'neraca_kekayaan' => $this->neracaKekayaan($input),
                'tujuan_keuangan' => $this->tujuanKeuangan(),
                'rencana_pensiun_pendidikan' => $this->rencanaPensiunPendidikan($input),
                'daftar_kategori' => $this->daftarKategori(),
                'catat_transaksi' => $this->catatTransaksi($user, $input),
                default => ['error' => "Tool tidak dikenal: {$name}"],
            };
        });
    }

    /**
     * Eksekusi dengan identitas user aktif agar global scope tenancy berlaku.
     */
    private function runAs(User $user, callable $fn): array
    {
        $previous = Auth::user();
        Auth::setUser($user);

        try {
            return $fn();
        } catch (\Throwable $e) {
            report($e);

            return ['error' => 'Gagal mengambil data: '.$e->getMessage()];
        } finally {
            if ($previous) {
                Auth::setUser($previous);
            } else {
                Auth::forgetUser();
            }
        }
    }

    // ------------------------------------------------------------------ tools

    private function ringkasanBulanan(array $input): array
    {
        [$year, $month] = $this->periode($input);

        $report = $this->budgetReport->monthReport($year, $month);
        $t = $report['totals'];

        return [
            'periode' => nama_bulan($month).' '.$year,
            'pemasukan' => $this->uang($t['income_actual']),
            'pengeluaran_hidup' => $this->uang($t['expense_actual']),
            'cicilan_utang' => $this->uang($t['debt_actual']),
            'investasi' => $this->uang($t['investment_actual']),
            'total_pengeluaran' => $this->uang($t['outflow_actual']),
            'saldo' => $this->uang($t['balance_actual']),
            'anggaran_pemasukan' => $this->uang($t['income_budget']),
            'anggaran_pengeluaran' => $this->uang($t['outflow_budget']),
            'rasio' => collect($this->ratioAnalysis->analyze($t))
                ->map(fn ($r) => [
                    'nama' => $r['label'],
                    'nilai' => $r['value'] !== null ? round($r['value'] * 100, 1).'%' : null,
                    'target' => $r['target'],
                    'status' => $r['status'],
                ])->all(),
            'peringatan' => collect($this->health->analyze($report))
                ->map(fn ($w) => ['judul' => $w['title'], 'pesan' => $w['message'], 'tingkat' => $w['severity']])
                ->all(),
        ];
    }

    private function anggaranVsAktual(array $input): array
    {
        [$year, $month] = $this->periode($input);
        $report = $this->budgetReport->monthReport($year, $month);

        $pos = collect($report['groups'])
            ->filter(fn ($g) => $g['budget'] > 0 || $g['actual'] > 0)
            ->map(fn ($g) => [
                'pos' => $g['name'],
                'jenis' => $g['type'],
                'anggaran' => $this->uang($g['budget']),
                'aktual' => $this->uang($g['actual']),
                'selisih' => $this->uang($g['budget'] - $g['actual']),
                'terpakai' => $g['budget'] > 0 ? round($g['actual'] / $g['budget'] * 100, 1).'%' : null,
                'jebol' => $g['budget'] > 0 && $g['actual'] > $g['budget'],
                'rincian' => collect($g['rows'])
                    ->filter(fn ($r) => $r['budget'] > 0 || $r['actual'] > 0)
                    ->map(fn ($r) => [
                        'kategori' => $r['category']->name,
                        'anggaran' => $this->uang($r['budget']),
                        'aktual' => $this->uang($r['actual']),
                    ])->values()->all(),
            ])->values()->all();

        return ['periode' => nama_bulan($month).' '.$year, 'pos' => $pos];
    }

    private function daftarTransaksi(array $input): array
    {
        $dari = Carbon::parse($input['dari'] ?? now()->startOfMonth())->toDateString();
        $sampai = Carbon::parse($input['sampai'] ?? now())->toDateString();
        $limit = min(max((int) ($input['limit'] ?? 50), 1), 200);

        $rows = Transaction::query()
            ->with('category.parent')
            // Batas atas dinaikkan ke akhir hari: sebagian driver menyimpan
            // kolom tanggal lengkap dengan jam, sehingga perbandingan sampai
            // "YYYY-MM-DD" saja akan menjatuhkan transaksi di hari terakhir.
            ->whereBetween('date', [$dari.' 00:00:00', $sampai.' 23:59:59'])
            ->when(! empty($input['kategori_id']), fn ($q) => $q->where('category_id', (int) $input['kategori_id']))
            ->orderByDesc('date')
            ->limit($limit)
            ->get();

        return [
            'rentang' => "{$dari} s/d {$sampai}",
            'jumlah_baris' => $rows->count(),
            'total' => $this->uang((float) $rows->sum('amount')),
            'transaksi' => $rows->map(fn ($t) => [
                'tanggal' => $t->date->toDateString(),
                'kategori' => ($t->category->parent?->name ? $t->category->parent->name.' › ' : '').$t->category->name,
                'jenis' => $t->category->type,
                'nominal' => $this->uang($t->amount),
                'catatan' => $t->note,
                'berulang' => $t->isRecurring() ? "cicilan {$t->recurring_index}/{$t->recurring_months}" : null,
            ])->all(),
        ];
    }

    private function trenBulanan(array $input): array
    {
        $year = (int) ($input['tahun'] ?? now()->year);

        $rows = Transaction::query()
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->whereYear('transactions.date', $year)
            ->selectRaw('MONTH(transactions.date) AS m, categories.type AS type, SUM(transactions.amount) AS total')
            ->groupBy('m', 'type')
            ->get();

        $bulan = collect(range(1, 12))->map(function ($m) use ($rows) {
            $of = $rows->where('m', $m);
            $income = (float) $of->where('type', 'income')->sum('total');
            $outflow = (float) $of->whereIn('type', ['expense', 'debt', 'investment'])->sum('total');

            return [
                'bulan' => nama_bulan($m),
                'pemasukan' => $this->uang($income),
                'pengeluaran' => $this->uang($outflow),
                'saldo' => $this->uang($income - $outflow),
            ];
        })->all();

        return ['tahun' => $year, 'bulan' => $bulan];
    }

    private function neracaKekayaan(array $input): array
    {
        $year = (int) ($input['tahun'] ?? now()->year);
        $session = CheckupSession::with('neracaItems')->where('year', $year)->first();

        if (! $session) {
            return ['error' => "Belum ada check-up tahunan untuk {$year}. Sarankan user membuatnya lewat menu Check-Up Tahunan di aplikasi web."];
        }

        $summary = $this->neraca->summary($session, FamilyProfile::first());

        return [
            'tahun' => $year,
            'aset_likuid' => $this->uang($summary['buckets']['likuid']),
            'aset_produktif' => $this->uang($summary['buckets']['arus_kas_plus']),
            'aset_pakai' => $this->uang($summary['buckets']['arus_kas_minus']),
            'total_aset' => $this->uang($summary['total_assets']),
            'total_kewajiban' => $this->uang($summary['total_liabilities']),
            'kekayaan_bersih' => $this->uang($summary['net_worth']),
            'health_check' => $summary['check'] ? [
                'target' => $this->uang($summary['check']['target']),
                'selisih' => $this->uang($summary['check']['diff']),
                'status' => $summary['check']['status'],
                'penjelasan' => $summary['check']['verdict'],
            ] : 'Belum bisa dihitung — profil keluarga (umur & income) belum lengkap.',
        ];
    }

    private function tujuanKeuangan(): array
    {
        $goals = FinancialGoal::orderBy('target_months')->get();

        if ($goals->isEmpty()) {
            return ['tujuan' => [], 'catatan' => 'User belum punya tujuan keuangan. Bisa ditambahkan lewat menu Tujuan Keuangan.'];
        }

        return [
            'tujuan' => $goals->map(function ($goal) {
                $calc = $this->goalCalculator->analyze($goal);

                return [
                    'nama' => $goal->description,
                    'kelompok' => $goal->need_type === 'kebutuhan' ? 'NEED' : 'WANT',
                    'sifat' => $goal->nature,
                    'jangka' => $goal->horizon,
                    'target_bulan' => $goal->target_months,
                    'nilai_sekarang' => $this->uang($goal->amount_today),
                    'nilai_masa_depan' => $this->uang($calc['future_value']),
                    'dana_terkumpul' => $this->uang($goal->existing_fund),
                    'cicilan_per_bulan' => $this->uang($calc['monthly_saving']),
                    'tercapai' => $goal->is_achieved,
                ];
            })->all(),
        ];
    }

    private function rencanaPensiunPendidikan(array $input): array
    {
        $year = (int) ($input['tahun'] ?? now()->year);
        $session = CheckupSession::with(['dpsPlan', 'dpaPlans.levels', 'dpaPlans.child'])->where('year', $year)->first();

        if (! $session) {
            return ['error' => "Belum ada check-up tahunan untuk {$year}."];
        }

        $hasil = ['tahun' => $year];

        if ($session->dpsPlan) {
            $dps = $this->dpsCalculator->analyze($session->dpsPlan);
            $hasil['dana_pensiun'] = [
                'tahun_menuju_pensiun' => intdiv($dps['months_to_retirement'], 12),
                'biaya_bulanan_saat_pensiun' => $this->uang($dps['cost_at_retirement']),
                'skenario' => collect($dps['scenarios'])->map(fn ($s) => [
                    'nama' => $s['title'],
                    'dana_dibutuhkan' => $this->uang($s['corpus']),
                    'investasi_per_bulan' => $s['monthly_saving'] !== null ? $this->uang($s['monthly_saving']) : null,
                ])->all(),
            ];
        } else {
            $hasil['dana_pensiun'] = 'Belum diisi.';
        }

        $dpa = $session->dpaPlans->map(function ($plan) {
            $r = $this->dpaCalculator->analyze($plan);

            return [
                'anak' => $plan->child->name,
                'total_biaya_masa_depan' => $this->uang($r['totals']['future_cost']),
                'total_cicilan_per_bulan' => $this->uang($r['totals']['monthly_installment']),
                'jenjang' => collect($r['levels'])->map(fn ($l) => [
                    'jenjang' => $l['level_label'],
                    'biaya_masa_depan' => $this->uang($l['future_cost']),
                    'cicilan_per_bulan' => $this->uang($l['monthly_installment']),
                    'produk' => $l['product'],
                ])->all(),
            ];
        })->all();

        $hasil['dana_pendidikan'] = $dpa ?: 'Belum diisi.';

        return $hasil;
    }

    private function daftarKategori(): array
    {
        $groups = Category::with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->where('is_group', true)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $income = Category::leaves()->active()->where('type', 'income')->orderBy('sort_order')->get()
            ->map(fn ($c) => ['id' => $c->id, 'nama' => $c->name])->all();

        return [
            'pemasukan' => $income,
            'pos_pengeluaran' => $groups->map(fn ($g) => [
                'pos' => $g->name,
                'jenis' => $g->type,
                'sub_pos' => $g->children->map(fn ($c) => ['id' => $c->id, 'nama' => $c->name])->values()->all(),
            ])->all(),
        ];
    }

    private function catatTransaksi(User $user, array $input): array
    {
        $category = Category::leaves()->active()->find((int) ($input['kategori_id'] ?? 0));

        if (! $category) {
            return ['error' => 'kategori_id tidak valid. Panggil daftar_kategori dan pilih id dari sub_pos (bukan pos induk).'];
        }

        $amount = (float) ($input['nominal'] ?? 0);

        if ($amount < 1) {
            return ['error' => 'Nominal harus lebih dari 0.'];
        }

        try {
            $date = Carbon::parse($input['tanggal'] ?? now())->toDateString();
        } catch (\Throwable) {
            return ['error' => 'Format tanggal tidak valid, gunakan YYYY-MM-DD.'];
        }

        $pending = AiPendingTransaction::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'date' => $date,
            'amount' => $amount,
            'note' => isset($input['catatan']) ? mb_substr((string) $input['catatan'], 0, 255) : null,
            'status' => 'pending',
        ]);

        return [
            'status' => 'menunggu_konfirmasi',
            'id_pengajuan' => $pending->id,
            'ringkasan' => "{$category->name} — ".rupiah($amount)." — {$date}",
            'instruksi_untuk_asisten' => 'Transaksi BELUM tersimpan. Beri tahu user secara singkat apa yang akan dicatat dan minta mereka menekan tombol konfirmasi yang muncul.',
        ];
    }

    // ----------------------------------------------------------------- helper

    /** @return array{0:int,1:int} */
    private function periode(array $input): array
    {
        $year = (int) ($input['tahun'] ?? now()->year);
        $month = min(max((int) ($input['bulan'] ?? now()->month), 1), 12);

        return [$year, $month];
    }

    /** Angka dikirim ke model sebagai teks berformat agar tidak salah baca skala. */
    private function uang(float|string|null $value): string
    {
        return rupiah((float) $value);
    }
}

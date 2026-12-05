<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Category;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function index(int $year, int $month): View
    {
        abort_unless($month >= 1 && $month <= 12, 404);

        $sections = $this->sections();

        $budgets = Budget::query()
            ->where('year', $year)
            ->where('month', $month)
            ->get()
            ->keyBy('category_id');

        // Total setahun untuk baris tahunan — grid menampilkan angka total,
        // bukan porsi bulanannya.
        $yearSums = Budget::query()
            ->where('year', $year)
            ->where('frequency', 'yearly')
            ->selectRaw('category_id, SUM(amount) AS total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        $previousMonth = Carbon::create($year, $month, 1)->subMonth();
        $hasPreviousBudget = Budget::query()
            ->where('year', $previousMonth->year)
            ->where('month', $previousMonth->month)
            ->exists();

        return view('budgets.index', compact('sections', 'budgets', 'yearSums', 'year', 'month', 'previousMonth', 'hasPreviousBudget'));
    }

    public function upsert(Request $request, int $year, int $month): RedirectResponse
    {
        abort_unless($month >= 1 && $month <= 12, 404);

        $validated = $request->validate([
            'rows' => ['required', 'array'],
            'rows.*.amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'rows.*.frequency' => ['nullable', 'in:monthly,yearly'],
        ]);

        $leafIds = Category::leaves()->pluck('id')->flip();

        // Kategori yang saat ini punya sebaran anggaran tahunan di tahun ini.
        $yearlyCategoryIds = Budget::query()
            ->where('year', $year)
            ->where('frequency', 'yearly')
            ->distinct()
            ->pluck('category_id')
            ->flip();

        foreach ($validated['rows'] as $categoryId => $row) {
            $categoryId = (int) $categoryId;

            if (! $leafIds->has($categoryId)) {
                continue; // bukan kategori milik user / bukan leaf — abaikan
            }

            $amount = (float) ($row['amount'] ?? 0);
            $frequency = $row['frequency'] ?? 'monthly';

            if ($frequency === 'yearly') {
                // Nominal = total setahun → dibagi 12 dan diterapkan ke semua
                // bulan Januari–Desember tahun ini.
                if ($amount <= 0) {
                    Budget::query()
                        ->where('category_id', $categoryId)
                        ->where('year', $year)
                        ->delete();

                    continue;
                }

                $this->spreadYearly($categoryId, $year, $amount);

                continue;
            }

            // Beralih dari tahunan ke bulanan: buang sebaran tahunan lama
            // agar bulan-bulan lain tidak menyimpan porsi usang.
            if ($yearlyCategoryIds->has($categoryId)) {
                Budget::query()
                    ->where('category_id', $categoryId)
                    ->where('year', $year)
                    ->where('frequency', 'yearly')
                    ->delete();
            }

            if ($amount <= 0) {
                Budget::query()
                    ->where('category_id', $categoryId)
                    ->where('year', $year)
                    ->where('month', $month)
                    ->delete();

                continue;
            }

            Budget::updateOrCreate(
                ['user_id' => auth()->id(), 'category_id' => $categoryId, 'year' => $year, 'month' => $month],
                ['amount' => $amount, 'frequency' => 'monthly'],
            );
        }

        return redirect()
            ->route('anggaran.index', ['year' => $year, 'month' => $month])
            ->with('success', 'Anggaran '.nama_bulan($month)." {$year} berhasil disimpan.");
    }

    public function copyFromPreviousMonth(int $year, int $month): RedirectResponse
    {
        abort_unless($month >= 1 && $month <= 12, 404);

        $previous = Carbon::create($year, $month, 1)->subMonth();

        $rows = Budget::query()
            ->where('year', $previous->year)
            ->where('month', $previous->month)
            ->get();

        if ($rows->isEmpty()) {
            return redirect()
                ->route('anggaran.index', ['year' => $year, 'month' => $month])
                ->with('error', 'Tidak ada anggaran pada '.nama_bulan($previous->month).' '.$previous->year.' untuk disalin.');
        }

        // Total setahun sebaran tahunan di tahun sebelumnya (untuk salin lintas tahun).
        $previousYearSums = Budget::query()
            ->where('year', $previous->year)
            ->where('frequency', 'yearly')
            ->selectRaw('category_id, SUM(amount) AS total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        foreach ($rows as $row) {
            if ($row->frequency === 'yearly') {
                if ($previous->year === $year) {
                    continue; // sebaran tahunan sudah mencakup bulan tujuan
                }

                // Lintas tahun (Des → Jan): buat sebaran tahunan baru di tahun tujuan.
                $annual = (float) ($previousYearSums[$row->category_id] ?? ((float) $row->amount * 12));
                $this->spreadYearly($row->category_id, $year, $annual);

                continue;
            }

            Budget::updateOrCreate(
                ['user_id' => auth()->id(), 'category_id' => $row->category_id, 'year' => $year, 'month' => $month],
                ['amount' => $row->amount, 'frequency' => 'monthly'],
            );
        }

        return redirect()
            ->route('anggaran.index', ['year' => $year, 'month' => $month])
            ->with('success', 'Anggaran disalin dari '.nama_bulan($previous->month).' '.$previous->year.'.');
    }

    /**
     * Terapkan anggaran tahunan: total dibagi 12 ke seluruh bulan tahun tsb
     * (sisa pembulatan menempel di Januari agar jumlahnya persis sama).
     */
    private function spreadYearly(int $categoryId, int $year, float $annualAmount): void
    {
        $totalCents = (int) round($annualAmount * 100);
        $perCents = intdiv($totalCents, 12);
        $remainderCents = $totalCents - $perCents * 12;

        for ($m = 1; $m <= 12; $m++) {
            Budget::updateOrCreate(
                ['user_id' => auth()->id(), 'category_id' => $categoryId, 'year' => $year, 'month' => $m],
                [
                    'amount' => ($perCents + ($m === 1 ? $remainderCents : 0)) / 100,
                    'frequency' => 'yearly',
                ],
            );
        }
    }

    /**
     * Susunan section grid: Pemasukan + tiap pos dengan leaf aktifnya.
     */
    private function sections(): array
    {
        $sections = [];

        $income = Category::leaves()->active()->where('type', 'income')->orderBy('sort_order')->get();
        if ($income->isNotEmpty()) {
            $sections[] = ['name' => 'Pemasukan', 'type' => 'income', 'leaves' => $income];
        }

        $groups = Category::query()
            ->with(['children' => fn ($q) => $q->where('is_group', false)->where('is_active', true)->orderBy('sort_order')])
            ->where('is_group', true)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        foreach ($groups as $group) {
            if ($group->children->isNotEmpty()) {
                $sections[] = ['name' => $group->name, 'type' => $group->type, 'leaves' => $group->children];
            }
        }

        return $sections;
    }
}

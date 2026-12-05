<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Laporan anggaran vs realisasi per pos untuk satu bulan (padanan lembar anggaran).
 */
class BudgetReportService
{
    /**
     * @return array{
     *     income: array{rows: Collection, budget: float, actual: float},
     *     groups: Collection,
     *     totals: array<string, float>
     * }
     */
    public function monthReport(int $year, int $month, ?User $owner = null): array
    {
        $budgets = Budget::query()
            ->when($owner !== null, fn ($query) => $query->whereBelongsTo($owner, 'user'))
            ->where('year', $year)
            ->where('month', $month)
            ->get()
            ->keyBy('category_id');

        return $this->assemble(
            budgetAmounts: $budgets->map(fn ($b) => (float) $b->amount),
            frequencies: $budgets->map(fn ($b) => $b->frequency),
            actuals: Transaction::query()
                ->when($owner !== null, fn ($query) => $query->whereBelongsTo($owner, 'user'))
                ->whereYear('date', $year)
                ->whereMonth('date', $month)
                ->selectRaw('category_id, SUM(amount) AS total')
                ->groupBy('category_id')
                ->pluck('total', 'category_id'),
            owner: $owner,
        );
    }

    /**
     * Laporan agregat satu tahun penuh (anggaran & realisasi dijumlah 12 bulan).
     */
    public function yearReport(int $year): array
    {
        return $this->assemble(
            budgetAmounts: Budget::query()
                ->where('year', $year)
                ->selectRaw('category_id, SUM(amount) AS total')
                ->groupBy('category_id')
                ->pluck('total', 'category_id')
                ->map(fn ($v) => (float) $v),
            frequencies: collect(),
            actuals: Transaction::query()
                ->whereYear('date', $year)
                ->selectRaw('category_id, SUM(amount) AS total')
                ->groupBy('category_id')
                ->pluck('total', 'category_id'),
        );
    }

    private function assemble($budgetAmounts, $frequencies, $actuals, ?User $owner = null): array
    {
        $leaves = Category::query()
            ->when($owner !== null, fn ($query) => $query->whereBelongsTo($owner, 'user'))
            ->with(['parent' => fn ($query) => $query->when($owner !== null, fn ($query) => $query->whereBelongsTo($owner, 'user'))])
            ->leaves()
            ->orderBy('sort_order')
            ->get();

        $budgets = $budgetAmounts;

        $makeRow = function (Category $leaf) use ($budgets, $frequencies, $actuals) {
            $budget = (float) ($budgets->get($leaf->id) ?? 0);
            $actual = (float) ($actuals->get($leaf->id) ?? 0);

            return [
                'category' => $leaf,
                'frequency' => $frequencies->get($leaf->id) ?? 'monthly',
                'budget' => $budget,
                'actual' => $actual,
                'diff' => $budget - $actual,
                'pct' => $budget > 0 ? $actual / $budget : null,
            ];
        };

        // Tampilkan leaf yang aktif, atau nonaktif tapi masih punya angka.
        $visible = $leaves->filter(
            fn (Category $c) => $c->is_active
                || (float) ($budgets->get($c->id) ?? 0) > 0
                || (float) ($actuals->get($c->id) ?? 0) > 0
        );

        $incomeRows = $visible->where('type', 'income')->values()->map($makeRow);

        $groups = $visible
            ->filter(fn (Category $c) => $c->parent !== null)
            ->groupBy('parent_id')
            ->map(function (Collection $children) use ($makeRow) {
                $parent = $children->first()->parent;
                $rows = $children->values()->map($makeRow);

                return [
                    'name' => $parent->name,
                    'type' => $parent->type,
                    'sort_order' => $parent->sort_order,
                    'rows' => $rows,
                    'budget' => (float) $rows->sum('budget'),
                    'actual' => (float) $rows->sum('actual'),
                ];
            })
            ->sortBy('sort_order')
            ->values();

        $sumByType = function (string $type, string $key) use ($groups) {
            return (float) $groups->where('type', $type)->sum($key);
        };

        $totals = [
            'income_budget' => (float) $incomeRows->sum('budget'),
            'income_actual' => (float) $incomeRows->sum('actual'),
            'expense_budget' => $sumByType('expense', 'budget'),
            'expense_actual' => $sumByType('expense', 'actual'),
            'debt_budget' => $sumByType('debt', 'budget'),
            'debt_actual' => $sumByType('debt', 'actual'),
            'investment_budget' => $sumByType('investment', 'budget'),
            'investment_actual' => $sumByType('investment', 'actual'),
        ];

        $totals['outflow_budget'] = $totals['expense_budget'] + $totals['debt_budget'] + $totals['investment_budget'];
        $totals['outflow_actual'] = $totals['expense_actual'] + $totals['debt_actual'] + $totals['investment_actual'];
        $totals['balance_budget'] = $totals['income_budget'] - $totals['outflow_budget'];
        $totals['balance_actual'] = $totals['income_actual'] - $totals['outflow_actual'];

        return [
            'income' => [
                'rows' => $incomeRows,
                'budget' => $totals['income_budget'],
                'actual' => $totals['income_actual'],
            ],
            'groups' => $groups,
            'totals' => $totals,
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\FinancialGoalRequest;
use App\Models\FinancialGoal;
use App\Services\GoalCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FinancialGoalController extends Controller
{
    public function __construct(private readonly GoalCalculator $calculator) {}

    public function index(): View
    {
        $goals = FinancialGoal::query()
            ->orderBy('is_achieved')
            ->orderBy('target_months')
            ->get()
            ->map(function (FinancialGoal $goal) {
                $goal->setAttribute('calc', $this->calculator->analyze($goal));

                return $goal;
            });

        $totalMonthlySaving = (float) $goals
            ->where('is_achieved', false)
            ->sum(fn ($g) => $g->calc['monthly_saving']);

        return view('goals.index', compact('goals', 'totalMonthlySaving'));
    }

    public function create(): View
    {
        return view('goals.create', ['products' => GoalCalculator::PRODUCT_BY_HORIZON]);
    }

    public function store(FinancialGoalRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['horizon'] = GoalCalculator::horizonFromMonths((int) $data['target_months']);
        $data['existing_fund'] = $data['existing_fund'] ?? 0;
        // Asumsi imbal hasil otomatis mengikuti produk yang disarankan per horizon.
        $data['expected_return_pct'] = GoalCalculator::PRODUCT_BY_HORIZON[$data['horizon']]['return_pct'];

        FinancialGoal::create($data);

        return redirect()->route('tujuan.index')
            ->with('success', 'Tujuan keuangan berhasil ditambahkan.');
    }

    public function edit(FinancialGoal $tujuan): View
    {
        return view('goals.edit', [
            'goal' => $tujuan,
            'products' => GoalCalculator::PRODUCT_BY_HORIZON,
        ]);
    }

    public function update(FinancialGoalRequest $request, FinancialGoal $tujuan): RedirectResponse
    {
        $data = $request->validated();
        $data['horizon'] = GoalCalculator::horizonFromMonths((int) $data['target_months']);
        $data['existing_fund'] = $data['existing_fund'] ?? 0;
        $data['expected_return_pct'] = GoalCalculator::PRODUCT_BY_HORIZON[$data['horizon']]['return_pct'];
        $data['is_achieved'] = $request->boolean('is_achieved');

        $tujuan->update($data);

        return redirect()->route('tujuan.index')
            ->with('success', 'Tujuan keuangan berhasil diperbarui.');
    }

    public function destroy(FinancialGoal $tujuan): RedirectResponse
    {
        $tujuan->delete();

        return redirect()->route('tujuan.index')
            ->with('success', 'Tujuan keuangan berhasil dihapus.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\FinancialGoal;
use App\Models\CheckupSession;
use App\Services\BudgetReportService;
use App\Services\FinancialHealthService;
use App\Services\GoalCalculator;
use App\Services\NeracaService;
use App\Services\RatioAnalysisService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly BudgetReportService $budgetReport,
        private readonly RatioAnalysisService $ratioAnalysis,
        private readonly NeracaService $neracaService,
        private readonly GoalCalculator $goalCalculator,
        private readonly FinancialHealthService $financialHealth,
    ) {}

    public function index(Request $request): View
    {
        $year = (int) $request->query('year', now()->year);
        $month = (int) $request->query('month', now()->month);
        $year = min(max($year, 2000), 2100);
        $month = min(max($month, 1), 12);

        $mode = $request->query('mode') === 'year' ? 'year' : 'month';

        $report = $mode === 'year'
            ? $this->budgetReport->yearReport($year)
            : $this->budgetReport->monthReport($year, $month);

        $ratios = $this->ratioAnalysis->analyze($report['totals']);
        $healthWarnings = $this->financialHealth->analyze($report);

        // Mode tahunan: trend pemasukan vs pengeluaran per bulan sepanjang tahun.
        $monthlyTrend = null;

        if ($mode === 'year') {
            $byMonthType = \App\Models\Transaction::query()
                ->join('categories', 'categories.id', '=', 'transactions.category_id')
                ->whereYear('transactions.date', $year)
                ->selectRaw('MONTH(transactions.date) AS m, categories.type AS type, SUM(transactions.amount) AS total')
                ->groupBy('m', 'type')
                ->get();

            $monthlyTrend = collect(range(1, 12))->map(function ($m) use ($byMonthType) {
                $ofMonth = $byMonthType->where('m', $m);
                $income = (float) $ofMonth->where('type', 'income')->sum('total');
                $outflow = (float) $ofMonth->whereIn('type', ['expense', 'debt', 'investment'])->sum('total');

                return [
                    'label' => mb_substr(nama_bulan($m), 0, 3),
                    'income' => $income,
                    'outflow' => $outflow,
                    'balance' => $income - $outflow,
                ];
            })->values();
        }

        // Chart: anggaran vs aktual per pos (hanya pos yang ada angkanya).
        $groupChart = $report['groups']
            ->filter(fn ($g) => $g['budget'] > 0 || $g['actual'] > 0)
            ->map(fn ($g) => [
                'name' => $g['name'],
                'budget' => (float) $g['budget'],
                'actual' => (float) $g['actual'],
            ])
            ->values();

        // Chart: komposisi pengeluaran aktual bulan ini per pos.
        $expenseChart = $report['groups']
            ->filter(fn ($g) => $g['actual'] > 0)
            ->map(fn ($g) => ['name' => $g['name'], 'value' => (float) $g['actual']])
            ->values();

        // Trend kekayaan bersih antar sesi check-up.
        $netWorthTrend = CheckupSession::with('neracaItems')
            ->orderBy('year')
            ->get()
            ->map(fn (CheckupSession $s) => [
                'year' => $s->year,
                'net_worth' => $this->neracaService->summary($s)['net_worth'],
            ]);

        // Tujuan keuangan aktif teratas.
        $goals = FinancialGoal::where('is_achieved', false)
            ->orderBy('target_months')
            ->limit(5)
            ->get()
            ->map(function (FinancialGoal $goal) {
                $calc = $this->goalCalculator->analyze($goal);
                $progress = $calc['future_value'] > 0
                    ? min($calc['existing_fund_fv'] / $calc['future_value'], 1)
                    : 0;

                $goal->setAttribute('calc', $calc);
                $goal->setAttribute('progress', $progress);

                return $goal;
            });

        return view('dashboard.index', [
            'mode' => $mode,
            'year' => $year,
            'month' => $month,
            'totals' => $report['totals'],
            'ratios' => $ratios,
            'healthWarnings' => $healthWarnings,
            'groupChart' => $groupChart,
            'expenseChart' => $expenseChart,
            'monthlyTrend' => $monthlyTrend,
            'netWorthTrend' => $netWorthTrend,
            'goals' => $goals,
        ]);
    }
}

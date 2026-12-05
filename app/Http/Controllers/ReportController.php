<?php

namespace App\Http\Controllers;

use App\Services\BudgetReportService;
use App\Services\RatioAnalysisService;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private readonly BudgetReportService $budgetReport,
        private readonly RatioAnalysisService $ratioAnalysis,
    ) {}

    public function budgetVsActual(int $year, int $month): View
    {
        abort_unless($month >= 1 && $month <= 12, 404);

        $report = $this->budgetReport->monthReport($year, $month);

        return view('reports.budget-vs-actual', [
            'report' => $report,
            'year' => $year,
            'month' => $month,
        ]);
    }

    public function ratios(int $year, int $month): View
    {
        abort_unless($month >= 1 && $month <= 12, 404);

        $report = $this->budgetReport->monthReport($year, $month);
        $ratios = $this->ratioAnalysis->analyze($report['totals']);

        return view('reports.ratios', [
            'totals' => $report['totals'],
            'ratios' => $ratios,
            'year' => $year,
            'month' => $month,
        ]);
    }
}

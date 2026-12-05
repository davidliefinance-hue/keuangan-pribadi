<?php

namespace App\Http\Controllers;

use App\Models\FamilyProfile;
use App\Models\CheckupSession;
use App\Services\AssetAllocationCalculator;
use App\Services\BudgetReportService;
use App\Services\DpaCalculator;
use App\Services\DpsCalculator;
use App\Services\NeracaService;
use App\Services\RatioAnalysisService;
use Illuminate\View\View;

class PrintController extends Controller
{
    public function __construct(
        private readonly BudgetReportService $budgetReport,
        private readonly RatioAnalysisService $ratioAnalysis,
        private readonly NeracaService $neracaService,
        private readonly AssetAllocationCalculator $allocationCalculator,
        private readonly DpsCalculator $dpsCalculator,
        private readonly DpaCalculator $dpaCalculator,
    ) {}

    public function checkup(CheckupSession $checkup): View
    {
        $profile = FamilyProfile::with('children')->first();

        $neracaSummary = $this->neracaService->summary($checkup, $profile);

        $allocations = $checkup->assetAllocations
            ->map(function ($allocation) {
                $allocation->setAttribute('calc', $this->allocationCalculator->analyze($allocation));

                return $allocation;
            })
            ->groupBy('variant');

        $dpsResult = $checkup->dpsPlan ? $this->dpsCalculator->analyze($checkup->dpsPlan) : null;

        $dpaResults = $checkup->dpaPlans()->with(['levels', 'child'])->get()
            ->map(fn ($plan) => [
                'child' => $plan->child,
                'result' => $this->dpaCalculator->analyze($plan),
            ]);

        $returns = $checkup->investmentReturns;
        $returnTotalValue = (float) $returns->sum('asset_value');
        $returnTotal = (float) $returns->sum('yearly_return_amount');

        return view('print.checkup', [
            'session' => $checkup,
            'profile' => $profile,
            'neracaSummary' => $neracaSummary,
            'neracaItems' => $checkup->neracaItems,
            'allocations' => $allocations,
            'dpsPlan' => $checkup->dpsPlan,
            'dpsResult' => $dpsResult,
            'dpaResults' => $dpaResults,
            'returns' => $returns,
            'returnTotalValue' => $returnTotalValue,
            'returnTotal' => $returnTotal,
            'roi' => $returnTotalValue > 0 ? $returnTotal / $returnTotalValue : null,
        ]);
    }

    public function anggaran(int $year, int $month): View
    {
        abort_unless($month >= 1 && $month <= 12, 404);

        $report = $this->budgetReport->monthReport($year, $month);
        $ratios = $this->ratioAnalysis->analyze($report['totals']);

        return view('print.anggaran', [
            'report' => $report,
            'ratios' => $ratios,
            'year' => $year,
            'month' => $month,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiUsage;
use App\Services\Ai\AiUsageTracker;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Laporan biaya asisten AI per pengguna — supaya pengelola bisa melihat
 * apakah pemakaian masih sepadan dengan harga langganan.
 */
class AiUsageAdminController extends Controller
{
    public function __invoke(Request $request, AiUsageTracker $tracker): View
    {
        $year = (int) $request->integer('tahun', now()->year);
        $month = (int) $request->integer('bulan', now()->month);

        if ($month < 1 || $month > 12) {
            $month = now()->month;
        }

        $rows = $tracker->monthlyReport($year, $month);

        $perFeature = AiUsage::withoutGlobalScopes()
            ->selectRaw('feature, COUNT(*) as calls, SUM(cost_usd) as cost_usd')
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->groupBy('feature')
            ->get();

        return view('admin.ai-usage', [
            'rows' => $rows,
            'perFeature' => $perFeature,
            'year' => $year,
            'month' => $month,
            'totalCost' => (float) $rows->sum('cost_usd'),
            'totalCalls' => (int) $rows->sum('calls'),
            'quota' => $tracker->quotaPerMonth(),
            'years' => range(now()->year, now()->year - 4),
        ]);
    }
}

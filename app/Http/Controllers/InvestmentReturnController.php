<?php

namespace App\Http\Controllers;

use App\Models\InvestmentReturn;
use App\Models\CheckupSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InvestmentReturnController extends Controller
{
    /** Target ROI portofolio tahunan sesuai default workbook keuangan. */
    public const TARGET_ROI_PCT = 10.0;

    public function edit(CheckupSession $checkup): View
    {
        $rows = $checkup->investmentReturns;

        $totalValue = (float) $rows->sum('asset_value');
        $totalReturn = (float) $rows->sum('yearly_return_amount');
        $roi = $totalValue > 0 ? $totalReturn / $totalValue : null;

        return view('checkup.imbal-hasil', [
            'session' => $checkup,
            'rows' => $rows,
            'totalValue' => $totalValue,
            'totalReturn' => $totalReturn,
            'roi' => $roi,
            'targetRoi' => self::TARGET_ROI_PCT / 100,
        ]);
    }

    public function update(Request $request, CheckupSession $checkup): RedirectResponse
    {
        $validated = $request->validate([
            'rows' => ['required', 'array'],
            'rows.*.asset_value' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'rows.*.yearly_return_amount' => ['nullable', 'numeric', 'min:-999999999999999', 'max:999999999999999'],
            'rows.*.return_type' => ['nullable', Rule::in(array_keys(InvestmentReturn::RETURN_TYPES))],
            'rows.*.suggestion' => ['nullable', Rule::in(array_keys(InvestmentReturn::SUGGESTIONS))],
        ]);

        DB::transaction(function () use ($validated, $checkup) {
            $rows = $checkup->investmentReturns->keyBy('id');

            foreach ($validated['rows'] as $id => $data) {
                $row = $rows->get((int) $id);
                if (! $row) {
                    continue;
                }

                $row->update([
                    'asset_value' => (float) ($data['asset_value'] ?? 0),
                    'yearly_return_amount' => (float) ($data['yearly_return_amount'] ?? 0),
                    'return_type' => $data['return_type'] ?? $row->return_type,
                    'suggestion' => $data['suggestion'] ?? null,
                ]);
            }
        });

        return redirect()
            ->route('checkup.imbal-hasil.edit', $checkup)
            ->with('success', 'Data imbal hasil '.$checkup->year.' disimpan.');
    }
}

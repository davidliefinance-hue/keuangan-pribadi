<?php

namespace App\Http\Controllers;

use App\Models\AssetAllocation;
use App\Models\CheckupSession;
use App\Services\AssetAllocationCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AssetAllocationController extends Controller
{
    public function __construct(private readonly AssetAllocationCalculator $calculator) {}

    public function edit(CheckupSession $checkup, string $variant = 'sejak_awal'): View
    {
        abort_unless(array_key_exists($variant, AssetAllocation::VARIANTS), 404);

        $rows = $checkup->assetAllocations()
            ->where('variant', $variant)
            ->get()
            ->map(function (AssetAllocation $allocation) {
                $allocation->setAttribute('calc', $this->calculator->analyze($allocation));

                return $allocation;
            });

        $totals = [
            'invested' => (float) $rows->sum(fn ($r) => $r->calc['invested']),
            'expected' => (float) $rows->sum(fn ($r) => $r->calc['expected_value']),
            'current' => (float) $rows->sum('current_value'),
            'growth' => (float) $rows->sum(fn ($r) => $r->calc['growth']),
        ];

        return view('checkup.alokasi', [
            'session' => $checkup,
            'variant' => $variant,
            'rows' => $rows,
            'totals' => $totals,
        ]);
    }

    public function update(Request $request, CheckupSession $checkup, string $variant = 'sejak_awal'): RedirectResponse
    {
        abort_unless(array_key_exists($variant, AssetAllocation::VARIANTS), 404);

        $validated = $request->validate([
            'rows' => ['required', 'array'],
            'rows.*.initial_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'rows.*.top_up_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'rows.*.purchase_year' => ['nullable', 'integer', 'between:1950,2100'],
            'rows.*.duration_years' => ['nullable', 'numeric', 'between:0,99'],
            'rows.*.expected_return_pct' => ['nullable', 'numeric', 'between:0,100'],
            'rows.*.current_value' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
        ]);

        DB::transaction(function () use ($validated, $checkup, $variant) {
            $rows = $checkup->assetAllocations()->where('variant', $variant)->get()->keyBy('id');

            foreach ($validated['rows'] as $id => $data) {
                $row = $rows->get((int) $id);
                if (! $row) {
                    continue;
                }

                $duration = $data['duration_years'] ?? null;

                if ($duration === null && ! empty($data['purchase_year'])) {
                    $duration = max($checkup->year - (int) $data['purchase_year'], 0);
                }

                $row->update([
                    'initial_amount' => (float) ($data['initial_amount'] ?? 0),
                    'top_up_amount' => (float) ($data['top_up_amount'] ?? 0),
                    'purchase_year' => $data['purchase_year'] ?? null,
                    'duration_years' => $duration,
                    'expected_return_pct' => (float) ($data['expected_return_pct'] ?? 0),
                    'current_value' => (float) ($data['current_value'] ?? 0),
                ]);
            }
        });

        return redirect()
            ->route('checkup.alokasi.edit', ['checkup' => $checkup, 'variant' => $variant])
            ->with('success', 'Alokasi aset ('.AssetAllocation::VARIANTS[$variant].') berhasil disimpan.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\DpsPlan;
use App\Models\FamilyProfile;
use App\Models\CheckupSession;
use App\Services\DpsCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DpsController extends Controller
{
    public function __construct(private readonly DpsCalculator $calculator) {}

    public function edit(CheckupSession $checkup): View
    {
        $profile = FamilyProfile::first();

        $plan = $checkup->dpsPlan ?? new DpsPlan([
            'current_age' => $profile?->husband_age ?? 30,
            'retirement_age' => $profile?->retirement_age ?? 55,
            'life_expectancy' => $profile?->life_expectancy ?? 75,
            'inflation_pct' => 6,
            'return_pct' => 10,
            'cost_reduction_pct' => 20,
        ]);

        $result = $plan->exists ? $this->calculator->analyze($plan) : null;

        return view('checkup.dps', [
            'session' => $checkup,
            'plan' => $plan,
            'result' => $result,
        ]);
    }

    public function update(Request $request, CheckupSession $checkup): RedirectResponse
    {
        $validated = $request->validate([
            'monthly_cost_now' => ['required', 'numeric', 'min:1', 'max:999999999999999'],
            'current_age' => ['required', 'integer', 'between:17,90'],
            'retirement_age' => ['required', 'integer', 'between:40,90', 'gt:current_age'],
            'life_expectancy' => ['required', 'integer', 'between:50,110', 'gt:retirement_age'],
            'current_savings' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'inflation_pct' => ['required', 'numeric', 'between:0,50'],
            'return_pct' => ['required', 'numeric', 'between:0.1,100'],
            'cost_reduction_pct' => ['required', 'numeric', 'between:0,90'],
        ], [
            'retirement_age.gt' => 'Usia pensiun harus lebih besar dari umur sekarang.',
            'life_expectancy.gt' => 'Ekspektasi umur maksimum harus lebih besar dari usia pensiun.',
        ], [
            'monthly_cost_now' => 'biaya bulanan sekarang',
            'current_age' => 'umur sekarang',
            'retirement_age' => 'usia pensiun',
            'life_expectancy' => 'ekspektasi umur maksimum',
            'current_savings' => 'tabungan saat ini',
            'inflation_pct' => 'asumsi inflasi',
            'return_pct' => 'asumsi return investasi',
            'cost_reduction_pct' => 'pengurangan biaya',
        ]);

        $validated['current_savings'] = $validated['current_savings'] ?? 0;

        DpsPlan::updateOrCreate(
            ['checkup_session_id' => $checkup->id, 'user_id' => auth()->id()],
            $validated,
        );

        return redirect()
            ->route('checkup.dps.edit', $checkup)
            ->with('success', 'Perhitungan Dana Pensiun (DPS) '.$checkup->year.' disimpan.');
    }
}

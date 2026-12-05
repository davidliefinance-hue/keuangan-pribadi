<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\DpaLevel;
use App\Models\DpaPlan;
use App\Models\CheckupSession;
use App\Services\DpaCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DpaController extends Controller
{
    public function __construct(private readonly DpaCalculator $calculator) {}

    public function index(CheckupSession $checkup): View
    {
        $children = Child::orderBy('sort_order')->get();
        $plans = $checkup->dpaPlans()->with('levels')->get()->keyBy('child_id');

        $rows = $children->map(function (Child $child) use ($plans) {
            $plan = $plans->get($child->id);
            $summary = null;

            if ($plan) {
                $plan->setRelation('child', $child);
                $summary = $this->calculator->analyze($plan)['totals'];
            }

            return ['child' => $child, 'plan' => $plan, 'summary' => $summary];
        });

        return view('checkup.dpa-index', ['session' => $checkup, 'rows' => $rows]);
    }

    public function edit(CheckupSession $checkup, Child $child): View
    {
        $plan = $checkup->dpaPlans()->with('levels')->where('child_id', $child->id)->first();

        if (! $plan) {
            $plan = new DpaPlan([
                'inflation_pct' => 8,
                'return_short_pct' => 4,
                'return_medium_pct' => 6,
                'return_long_pct' => 10,
                'months_ahead_ready' => 6,
                'existing_fund' => 0,
            ]);
        }

        $plan->setRelation('child', $child);

        $levels = collect(DpaLevel::LEVELS)->map(function ($label, $key) use ($plan, $child) {
            $existing = $plan->exists ? $plan->levels->firstWhere('level', $key) : null;

            return [
                'key' => $key,
                'label' => $label,
                'entry_age_years' => $existing->entry_age_years
                    ?? ($key === 'tk' ? $child->tk_entry_age_years : DpaLevel::DEFAULT_ENTRY_AGES[$key]),
                'uang_pangkal' => (float) ($existing->uang_pangkal ?? 0),
                'insurance_value' => (float) ($existing->insurance_value ?? 0),
            ];
        });

        $result = $plan->exists ? $this->calculator->analyze($plan) : null;

        return view('checkup.dpa', [
            'session' => $checkup,
            'child' => $child,
            'plan' => $plan,
            'levels' => $levels,
            'result' => $result,
        ]);
    }

    public function update(Request $request, CheckupSession $checkup, Child $child): RedirectResponse
    {
        $validated = $request->validate([
            'inflation_pct' => ['required', 'numeric', 'between:0,50'],
            'return_short_pct' => ['required', 'numeric', 'between:0,100'],
            'return_medium_pct' => ['required', 'numeric', 'between:0,100'],
            'return_long_pct' => ['required', 'numeric', 'between:0,100'],
            'months_ahead_ready' => ['required', 'integer', 'between:1,12'],
            'existing_fund' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'levels' => ['required', 'array'],
            'levels.*.entry_age_years' => ['required', 'integer', 'between:1,40'],
            'levels.*.uang_pangkal' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'levels.*.insurance_value' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
        ], [], [
            'inflation_pct' => 'inflasi pendidikan',
            'months_ahead_ready' => 'buffer bulan di depan',
            'existing_fund' => 'dana yang sudah dimiliki',
        ]);

        DB::transaction(function () use ($validated, $checkup, $child) {
            $plan = DpaPlan::updateOrCreate(
                ['checkup_session_id' => $checkup->id, 'child_id' => $child->id, 'user_id' => auth()->id()],
                [
                    'inflation_pct' => $validated['inflation_pct'],
                    'return_short_pct' => $validated['return_short_pct'],
                    'return_medium_pct' => $validated['return_medium_pct'],
                    'return_long_pct' => $validated['return_long_pct'],
                    'months_ahead_ready' => $validated['months_ahead_ready'],
                    'existing_fund' => $validated['existing_fund'] ?? 0,
                ],
            );

            foreach ($validated['levels'] as $key => $row) {
                if (! array_key_exists($key, DpaLevel::LEVELS)) {
                    continue;
                }

                DpaLevel::updateOrCreate(
                    ['dpa_plan_id' => $plan->id, 'level' => $key],
                    [
                        'entry_age_years' => (int) $row['entry_age_years'],
                        'uang_pangkal' => (float) ($row['uang_pangkal'] ?? 0),
                        'insurance_value' => (float) ($row['insurance_value'] ?? 0),
                    ],
                );
            }
        });

        return redirect()
            ->route('checkup.dpa.edit', ['checkup' => $checkup, 'child' => $child])
            ->with('success', 'Rencana Dana Pendidikan '.$child->name.' disimpan.');
    }
}

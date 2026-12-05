<?php

namespace App\Http\Controllers;

use App\Services\KprCalculator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KprCalculatorController extends Controller
{
    public function __construct(private readonly KprCalculator $calculator) {}

    public function show(Request $request): View
    {
        $result = null;
        $input = [
            'monthly_income' => null,
            'existing_installment' => null,
            'tenor_years' => 15,
            'annual_rate_pct' => 6.0,
            'house_price' => null,
            'dp_percent' => null,
        ];

        if ($request->query->count() > 0 && $request->query('hitung')) {
            $validated = $request->validate([
                'monthly_income' => ['required', 'numeric', 'min:1'],
                'existing_installment' => ['nullable', 'numeric', 'min:0'],
                'tenor_years' => ['required', 'integer', 'between:1,35'],
                'annual_rate_pct' => ['required', 'numeric', 'between:0,50'],
                'house_price' => ['nullable', 'numeric', 'min:0'],
                'dp_percent' => ['nullable', 'numeric', 'between:0,95'],
            ], [], [
                'monthly_income' => 'penghasilan bulanan',
                'existing_installment' => 'cicilan berjalan',
                'tenor_years' => 'jangka waktu',
                'annual_rate_pct' => 'suku bunga',
                'house_price' => 'harga rumah',
                'dp_percent' => 'persentase DP',
            ]);

            $input = array_merge($input, $validated);

            $result = $this->calculator->analyze(
                (float) $validated['monthly_income'],
                (float) ($validated['existing_installment'] ?? 0),
                (int) $validated['tenor_years'],
                (float) $validated['annual_rate_pct'],
                isset($validated['house_price']) ? (float) $validated['house_price'] : null,
                isset($validated['dp_percent']) && $validated['dp_percent'] !== null && $validated['dp_percent'] !== ''
                    ? (float) $validated['dp_percent']
                    : null,
            );
        }

        return view('calculators.kpr', compact('result', 'input'));
    }
}

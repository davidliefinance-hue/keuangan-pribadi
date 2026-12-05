<?php

namespace App\Http\Requests;

use App\Models\FinancialGoal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinancialGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:255'],
            'need_type' => ['required', Rule::in(array_keys(FinancialGoal::NEED_TYPES))],
            'nature' => ['required', Rule::in(array_keys(FinancialGoal::NATURES))],
            'amount_today' => ['required', 'numeric', 'min:1', 'max:999999999999999'],
            'existing_fund' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'target_months' => ['required', 'integer', 'between:1,600'],
            'product' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_achieved' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'description' => 'nama tujuan',
            'need_type' => 'kelompok (NEED/WANT)',
            'nature' => 'sifat tujuan',
            'amount_today' => 'nilai saat ini',
            'existing_fund' => 'dana yang sudah ada',
            'target_months' => 'target waktu (bulan)',
            'product' => 'produk investasi',
        ];
    }
}

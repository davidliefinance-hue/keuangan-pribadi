<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date', 'before_or_equal:'.now()->addYear()->toDateString()],
            'category_id' => [
                'required', 'integer',
                Rule::exists('categories', 'id')
                    ->where('user_id', $this->user()->id)
                    ->where('is_group', 0),
            ],
            'amount' => ['required', 'numeric', 'min:1', 'max:999999999999999'],
            'note' => ['nullable', 'string', 'max:255'],
            'recurring_months' => ['nullable', 'integer', 'between:2,12'],
        ];
    }

    public function attributes(): array
    {
        return [
            'date' => 'tanggal',
            'category_id' => 'kategori',
            'amount' => 'nominal',
            'note' => 'catatan',
            'recurring_months' => 'biaya berulang',
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.exists' => 'Kategori tidak valid — pilih sub-pos, bukan pos induk.',
        ];
    }
}

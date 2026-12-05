<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FamilyProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'husband_name' => ['nullable', 'string', 'max:100'],
            'husband_age' => ['nullable', 'integer', 'between:17,100'],
            'wife_name' => ['nullable', 'string', 'max:100'],
            'wife_age' => ['nullable', 'integer', 'between:17,100'],
            'retirement_age' => ['required', 'integer', 'between:40,80'],
            'life_expectancy' => ['required', 'integer', 'between:50,110', 'gt:retirement_age'],
            'husband_income_monthly' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'wife_income_monthly' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'other_income_monthly' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'dps_start_date' => ['nullable', 'date'],
            'dpa_start_date' => ['nullable', 'date'],

            'children' => ['nullable', 'array', 'max:4'],
            'children.*.id' => ['nullable', 'integer'],
            'children.*.name' => ['required', 'string', 'max:100'],
            'children.*.birth_date' => ['required', 'date', 'before_or_equal:today'],
            'children.*.tk_entry_age_years' => ['required', 'integer', 'between:3,8'],
        ];
    }

    public function attributes(): array
    {
        return [
            'husband_name' => 'nama suami',
            'husband_age' => 'umur suami',
            'wife_name' => 'nama istri',
            'wife_age' => 'umur istri',
            'retirement_age' => 'usia pensiun',
            'life_expectancy' => 'ekspektasi umur maksimum',
            'husband_income_monthly' => 'income suami',
            'wife_income_monthly' => 'income istri',
            'other_income_monthly' => 'income lainnya',
            'children.*.name' => 'nama anak',
            'children.*.birth_date' => 'tanggal lahir anak',
            'children.*.tk_entry_age_years' => 'umur masuk TK',
        ];
    }

    public function messages(): array
    {
        return [
            'children.max' => 'Maksimal 4 anak (mengikuti struktur DPA workbook keuangan).',
            'life_expectancy.gt' => 'Ekspektasi umur maksimum harus lebih besar dari usia pensiun.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $current = $this->route('kategori');

        return [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('categories', 'name')
                    ->where('user_id', $this->user()->id)
                    ->where('parent_id', $this->input('parent_id') ?: null)
                    ->ignore($current?->id),
            ],
            'type' => ['required', Rule::in(array_keys(Category::TYPES))],
            'kind' => ['required', Rule::in(['group', 'leaf'])],
            'parent_id' => ['nullable', 'integer'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $type = $this->input('type');
            $kind = $this->input('kind');
            $parentId = $this->input('parent_id');

            // Pemasukan selalu leaf tanpa induk (mengikuti struktur anggaran).
            if ($type === 'income' && $kind === 'group') {
                $v->errors()->add('kind', 'Kategori pemasukan tidak memakai pos induk — pilih Sub-pos.');
            }

            if ($kind === 'group' && $parentId) {
                $v->errors()->add('parent_id', 'Pos induk tidak boleh berada di dalam pos lain.');
            }

            if ($kind === 'leaf' && $type !== 'income') {
                if (! $parentId) {
                    $v->errors()->add('parent_id', 'Pilih pos induk untuk sub-pos ini.');

                    return;
                }

                $parent = Category::query()
                    ->whereKey($parentId)
                    ->where('is_group', true)
                    ->first();

                if (! $parent) {
                    $v->errors()->add('parent_id', 'Pos induk tidak ditemukan.');
                } elseif ($parent->type !== $type) {
                    $v->errors()->add('parent_id', 'Tipe sub-pos harus sama dengan tipe pos induknya ('.$parent->typeLabel().').');
                }
            }
        });
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama kategori',
            'type' => 'tipe',
            'kind' => 'jenis',
            'parent_id' => 'pos induk',
        ];
    }
}

<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('products', 'name')],
            'description' => ['nullable', 'string', 'max:1000'],
            'base_hpp' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama varian produk wajib diisi.',
            'name.unique' => 'Nama varian produk sudah terdaftar.',
            'base_hpp.required' => 'HPP dasar per pcs wajib diisi.',
            'base_hpp.min' => 'HPP tidak boleh bernilai negatif.',
        ];
    }
}

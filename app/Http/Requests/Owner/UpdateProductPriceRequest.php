<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductPriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'selling_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'selling_price.required' => 'Harga jual manual wajib diisi.',
        ];
    }
}

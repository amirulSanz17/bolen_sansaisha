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
            'hpp_per_unit' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'packaging_cost' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'additional_cost' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'target_margin_percent' => ['required', 'numeric', 'min:0', 'max:95'],
            'is_manual_price' => ['required', 'boolean'],
            'selling_price' => ['required_if:is_manual_price,true', 'nullable', 'numeric', 'min:0', 'max:99999999'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'target_margin_percent.max' => 'Target margin harus kurang dari 95%.',
            'selling_price.required_if' => 'Harga jual manual wajib diisi saat mode override aktif.',
        ];
    }
}

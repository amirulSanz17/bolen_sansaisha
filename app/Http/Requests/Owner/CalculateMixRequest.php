<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class CalculateMixRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'package_id' => ['required', 'integer', 'exists:product_packages,id'],
            'composition' => ['required', 'array', 'min:1'],
            'composition.*' => ['required', 'integer', 'min:0', 'max:100'],
            'packaging_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'additional_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'target_margin_percent' => ['nullable', 'numeric', 'min:0', 'max:95'],
        ];
    }
}

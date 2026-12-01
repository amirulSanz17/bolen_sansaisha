<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        $packageId = $this->route('package')?->id;

        return [
            'name' => ['required', 'string', 'max:50'],
            'quantity' => [
                'required',
                'integer',
                'min:1',
                'max:100',
                Rule::notIn([4]),
                Rule::unique('product_packages', 'quantity')->ignore($packageId),
            ],
            'allow_mix' => ['required', 'boolean'],
            'default_packaging_cost' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'default_additional_cost' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'mix_target_margin_percent' => ['required', 'numeric', 'min:0', 'max:95'],
            'is_mix_manual_price' => ['required', 'boolean'],
            'mix_selling_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.not_in' => 'Paket isi 4 tidak diperbolehkan sesuai aturan usaha Bolen Sansaisha.',
            'quantity.unique' => 'Ukuran paket dengan jumlah isi tersebut sudah ada.',
            'mix_target_margin_percent.max' => 'Target margin maksimal adalah 95%.',
        ];
    }
}

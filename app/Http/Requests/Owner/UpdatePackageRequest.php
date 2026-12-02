<?php

namespace App\Http\Requests\Owner;

use App\Models\ProductPackage;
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
                Rule::in(ProductPackage::ALLOWED_QUANTITIES),
                Rule::unique('product_packages', 'quantity')->ignore($packageId),
            ],
            'allow_mix' => ['required', 'boolean'],
            'mix_selling_price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.in' => 'Ukuran paket hanya dapat berupa satuan, isi 5, isi 6, isi 8, atau isi 10.',
            'quantity.unique' => 'Ukuran paket dengan jumlah isi tersebut sudah ada.',
        ];
    }
}

<?php

namespace App\Http\Requests\Order;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_active ?? false;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['pos', 'po'])],
            'customer_id' => ['nullable', 'required_if:type,po', 'integer', 'exists:customers,id'],
            'order_date' => ['nullable', 'date'],
            'delivery_date' => ['nullable', 'required_if:type,po', 'date'],
            'delivery_time' => ['nullable', 'date_format:H:i'],
            'delivery_method' => ['required', Rule::in(['pickup', 'delivery'])],
            'address_id' => ['nullable', 'integer', 'exists:customer_addresses,id'],
            'delivery_address' => ['nullable', 'string', 'max:1000'],
            'delivery_notes' => ['nullable', 'string', 'max:1000'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'initial_payment_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'initial_payment_method' => [
                Rule::requiredIf(fn (): bool => $this->input('type') === 'pos'
                    && is_numeric($this->input('initial_payment_amount'))
                    && (float) $this->input('initial_payment_amount') > 0),
                'nullable',
                Rule::in(Payment::METHODS),
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.package_id' => ['required', 'integer', 'exists:product_packages,id'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.is_mix' => ['required', 'boolean'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
            'items.*.mix_composition' => ['nullable', 'array'],
            'items.*.mix_composition.*' => ['integer', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.required_if' => 'Pelanggan wajib dipilih untuk pesanan Pre-Order (PO).',
            'delivery_date.required_if' => 'Tanggal penyerahan wajib diisi untuk pesanan Pre-Order (PO).',
            'initial_payment_method.required' => 'Metode pembayaran wajib dipilih jika pembayaran awal dicatat.',
            'items.required' => 'Tambahkan minimal 1 item bolen ke dalam pesanan.',
            'items.min' => 'Tambahkan minimal 1 item bolen ke dalam pesanan.',
        ];
    }
}

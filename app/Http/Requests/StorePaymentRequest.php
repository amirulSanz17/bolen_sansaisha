<?php

namespace App\Http\Requests;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_active ?? false;
    }

    public function rules(): array
    {
        return [
            'transaction_type' => ['required', Rule::in(['payment', 'refund'])],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'payment_method' => ['required', Rule::in(Payment::METHODS)],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'required_if:transaction_type,refund', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'notes.required_if' => 'Alasan refund wajib dicatat.',
            'amount.decimal' => 'Jumlah pembayaran hanya boleh memiliki maksimal dua angka desimal.',
            'payment_date.before_or_equal' => 'Tanggal pembayaran tidak boleh di masa depan.',
        ];
    }
}

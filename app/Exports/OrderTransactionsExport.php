<?php

namespace App\Exports;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemMix;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class OrderTransactionsExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(
        private readonly string $dateFrom,
        private readonly string $dateTo,
    ) {}

    /**
     * @return Builder<Order>
     */
    public function query(): Builder
    {
        return Order::query()
            ->with([
                'customer:id,name',
                'user:id,name',
                'items.mixItems',
                'payments.user:id,name',
            ])
            ->whereBetween('order_date', [$this->dateFrom, $this->dateTo])
            ->orderBy('order_date')
            ->orderBy('id');
    }

    public function headings(): array
    {
        return [
            'No. transaksi',
            'Tanggal transaksi',
            'Jenis',
            'Pelanggan',
            'Petugas',
            'Status pesanan',
            'Status pembayaran',
            'Tanggal penyerahan',
            'Rincian produk',
            'Subtotal',
            'Diskon',
            'Total',
            'Dibayar',
            'Sisa tagihan',
            'Rincian pembayaran',
        ];
    }

    public function map(mixed $row): array
    {
        if (! $row instanceof Order) {
            throw new InvalidArgumentException('Data ekspor transaksi harus berupa pesanan.');
        }

        return [
            $this->safeText($row->order_number),
            $row->order_date->toDateString(),
            strtoupper($row->type),
            $this->safeText($row->customer?->name ?? 'Pelanggan Umum'),
            $this->safeText($row->user?->name ?? '-'),
            $this->safeText($row->status),
            $this->safeText($row->payment_status),
            $row->delivery_date?->toDateString() ?? '-',
            $row->items
                ->map(fn (OrderItem $item): string => $this->itemDetails($item))
                ->implode("\n"),
            $row->subtotal,
            $row->discount,
            $row->total_amount,
            $row->amount_paid,
            $row->amount_due,
            $row->payments
                ->map(fn (Payment $payment): string => $this->paymentDetails($payment))
                ->implode("\n") ?: 'Belum ada pembayaran',
        ];
    }

    private function itemDetails(OrderItem $item): string
    {
        $details = sprintf(
            '%s - %s x %d (Subtotal: %s)',
            $this->safeText($item->product_name_snapshot),
            $this->safeText($item->package_name_snapshot),
            $item->quantity,
            $item->subtotal,
        );

        if ($item->is_mix) {
            $mixDetails = $item->mixItems
                ->map(fn (OrderItemMix $mixItem): string => sprintf(
                    '%s x %d',
                    $this->safeText($mixItem->product_name_snapshot),
                    $mixItem->quantity,
                ))
                ->implode(', ');

            return $details.' (Campuran: '.$mixDetails.')';
        }

        return $details;
    }

    private function paymentDetails(Payment $payment): string
    {
        return implode(' | ', [
            $payment->payment_date->toDateString(),
            $this->safeText($payment->payment_type),
            $this->safeText($payment->payment_method),
            $payment->amount,
            $this->safeText($payment->user?->name ?? '-'),
        ]);
    }

    private function safeText(string $value): string
    {
        return preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1
            ? "'".$value
            : $value;
    }
}

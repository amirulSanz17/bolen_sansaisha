<div>
    <!-- Life is available only in the present moment. - Thich Nhat Hanh -->
</div>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Transaksi Bolen Sansaisha</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm;
        }

        body {
            color: #2C2420;
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
        }

        h1 {
            font-size: 18px;
            margin: 0 0 4px;
        }

        p {
            margin: 0 0 12px;
        }

        table {
            border-collapse: collapse;
            table-layout: fixed;
            width: 100%;
        }

        th,
        td {
            border: 1px solid #EADBCE;
            padding: 5px;
            text-align: left;
            vertical-align: top;
            overflow-wrap: anywhere;
        }

        th {
            background: #FDF8F3;
        }

        tr {
            page-break-inside: avoid;
        }

        .money {
            text-align: right;
            white-space: nowrap;
        }

        .detail-line {
            margin-bottom: 3px;
        }
    </style>
</head>
<body>
    <h1>Laporan Transaksi Bolen Sansaisha</h1>
    <p>Periode tanggal transaksi: {{ $dateFrom }} sampai {{ $dateTo }}</p>

    <table>
        <thead>
            <tr>
                <th>No. transaksi / tanggal</th>
                <th>Pelanggan / petugas</th>
                <th>Rincian produk</th>
                <th>Subtotal / diskon / total</th>
                <th>Dibayar / sisa</th>
                <th>Rincian pembayaran</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td>
                        <strong>{{ $order->order_number }}</strong><br>
                        {{ $order->order_date->format('d/m/Y') }}<br>
                        {{ strtoupper($order->type) }} · {{ $order->status }}<br>
                        Pembayaran: {{ $order->payment_status }}
                    </td>
                    <td>
                        {{ $order->customer?->name ?? 'Pelanggan Umum' }}<br>
                        Petugas: {{ $order->user?->name ?? '-' }}<br>
                        Penyerahan: {{ $order->delivery_date?->format('d/m/Y') ?? '-' }}
                    </td>
                    <td>
                        @foreach ($order->items as $item)
                            <div class="detail-line">
                                {{ $item->product_name_snapshot }} · {{ $item->package_name_snapshot }}
                                x {{ $item->quantity }} ({{ number_format((float) $item->subtotal, 2, ',', '.') }})
                                @if ($item->is_mix)
                                    <br>
                                    Campuran:
                                    @foreach ($item->mixItems as $mixItem)
                                        {{ $loop->first ? '' : ', ' }}{{ $mixItem->product_name_snapshot }} x {{ $mixItem->quantity }}
                                    @endforeach
                                @endif
                            </div>
                        @endforeach
                    </td>
                    <td class="money">
                        {{ number_format((float) $order->subtotal, 2, ',', '.') }}<br>
                        Diskon: {{ number_format((float) $order->discount, 2, ',', '.') }}<br>
                        Total: {{ number_format((float) $order->total_amount, 2, ',', '.') }}
                    </td>
                    <td class="money">
                        {{ number_format((float) $order->amount_paid, 2, ',', '.') }}<br>
                        Sisa: {{ number_format((float) $order->amount_due, 2, ',', '.') }}
                    </td>
                    <td>
                        @forelse ($order->payments as $payment)
                            <div class="detail-line">
                                {{ $payment->payment_date->format('d/m/Y') }} ·
                                {{ $payment->payment_type }} · {{ $payment->payment_method }} ·
                                {{ number_format((float) $payment->amount, 2, ',', '.') }} ·
                                {{ $payment->user?->name ?? '-' }}
                                @if ($payment->notes)
                                    <br>{{ $payment->notes }}
                                @endif
                            </div>
                        @empty
                            Belum ada pembayaran
                        @endforelse
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Tidak ada transaksi pada rentang tanggal ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>

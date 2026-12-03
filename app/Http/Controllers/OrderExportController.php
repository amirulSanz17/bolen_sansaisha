<?php

namespace App\Http\Controllers;

use App\Exports\OrderTransactionsExport;
use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class OrderExportController extends Controller
{
    public function download(Request $request, string $format): Response
    {
        Gate::authorize('viewAny', Order::class);

        $filters = $request->validate([
            'date_from' => ['required', 'date_format:Y-m-d'],
            'date_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);

        $export = new OrderTransactionsExport($filters['date_from'], $filters['date_to']);
        $fileName = sprintf(
            'laporan-transaksi-%s-sampai-%s',
            $filters['date_from'],
            $filters['date_to'],
        );

        if ($format === 'pdf') {
            return Pdf::loadView('exports.orders', [
                'orders' => $export->query()->get(),
                'dateFrom' => $filters['date_from'],
                'dateTo' => $filters['date_to'],
            ])
                ->setPaper('a4', 'landscape')
                ->download($fileName.'.pdf');
        }

        $writerType = $format === 'csv' ? ExcelWriter::CSV : ExcelWriter::XLSX;

        return Excel::download($export, $fileName.'.'.$format, $writerType);
    }
}

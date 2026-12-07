<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\SalePaymentStatus;
use App\Http\Requests\ReportRequest;
use App\Services\ReportService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(ReportRequest $request): View
    {
        $filters = $request->filters();

        return view('reports.index', [
            'filters' => $filters,
            'summary' => $this->reports->summary($filters),
            'sales' => $this->reports->rows($filters)->paginate(15)->withQueryString(),
            'statuses' => SalePaymentStatus::options(),
            'methods' => PaymentMethod::options(),
        ]);
    }

    /** Unduh CSV sesuai filter yang sedang aktif. */
    public function export(ReportRequest $request): StreamedResponse
    {
        $filters = $request->filters();
        $name = 'laporan-penjualan-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8
            fputcsv($out, ['Nomor Transaksi', 'Tanggal', 'Pelanggan', 'Jumlah Laptop', 'Total Transaksi',
                'Total Dibayar', 'Sisa Pembayaran', 'Metode Pembayaran', 'Status'], ';');

            $this->reports->rows($filters)->chunk(200, function ($rows) use ($out) {
                foreach ($rows as $sale) {
                    $paid = $sale->paidAmount();
                    fputcsv($out, array_map(fn ($v) => $this->safeCell($v), [
                        $sale->invoice_number,
                        $sale->transaction_date->format('Y-m-d H:i'),
                        $sale->customerName(),
                        (int) $sale->items_quantity,
                        $sale->total_amount,
                        $paid,
                        max(0, $sale->total_amount - $paid),
                        ReportService::methodsLabel($sale),
                        $sale->payment_status->label(),
                    ]), ';');
                }
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Cegah CSV/Formula Injection: sel teks yang diawali = + - @ tidak boleh
     * dieksekusi sebagai rumus saat dibuka di Excel.
     */
    private function safeCell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}

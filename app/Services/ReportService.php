<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Laporan penjualan (PRD 3.6). Hanya transaksi valid (tidak dibatalkan);
 * total diterima hanya dari pembayaran CONFIRMED.
 */
class ReportService
{
    /**
     * @param  array{date_from:?string, date_to:?string, payment_status:?string, payment_method:?string}  $f
     */
    public function query(array $f): Builder
    {
        $q = Sale::query()->valid();

        if (! empty($f['date_from'])) {
            $q->where('transaction_date', '>=', Carbon::parse($f['date_from'])->startOfDay());
        }
        if (! empty($f['date_to'])) {
            $q->where('transaction_date', '<', Carbon::parse($f['date_to'])->addDay()->startOfDay());
        }
        if (! empty($f['payment_status'])) {
            $q->where('payment_status', $f['payment_status']);
        }
        if (! empty($f['payment_method'])) {
            // Transaksi yang punya pembayaran terkonfirmasi dengan metode tersebut.
            $q->whereHas('payments', fn ($p) => $p
                ->where('payment_status', PaymentStatus::Confirmed->value)
                ->where('payment_method', $f['payment_method']));
        }

        return $q;
    }

    /** Query untuk tabel laporan, lengkap dengan total dibayar dan metode. */
    public function rows(array $f): Builder
    {
        return $this->query($f)
            ->with(['customer', 'payments' => fn ($p) => $p->where('payment_status', PaymentStatus::Confirmed->value)])
            ->withPaidAmount()
            ->withSum('items as items_quantity', 'quantity')
            ->orderByDesc('transaction_date')->orderByDesc('id');
    }

    public function summary(array $f): array
    {
        $ids = $this->query($f)->select('sales.id');

        $totalSales = (int) $this->query($f)->sum('total_amount');
        $received = (int) Payment::whereIn('sale_id', $ids)
            ->where('payment_status', PaymentStatus::Confirmed->value)->sum('amount');

        return [
            'transactions' => $this->query($f)->count(),
            'items_sold' => (int) SaleItem::whereIn('sale_id', $this->query($f)->select('sales.id'))->sum('quantity'),
            'total_sales' => $totalSales,
            'total_received' => $received,
            'total_remaining' => max(0, $totalSales - $received),
        ];
    }

    /** Daftar metode dari pembayaran terkonfirmasi, misal "QRIS, Cash / Tunai". */
    public static function methodsLabel(Sale $sale): string
    {
        $labels = $sale->payments->map(fn ($p) => $p->payment_method->label())->unique()->values();

        return $labels->isEmpty() ? '-' : $labels->implode(', ');
    }
}

<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\SalePaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Data dashboard (PRD 3.1). Aturan:
 * - transaksi dibatalkan tidak dihitung,
 * - pendapatan = pembayaran CONFIRMED saja (pending tidak dihitung).
 */
class DashboardService
{
    public function summary(): array
    {
        return [
            'total_products' => Product::active()->count(),
            'total_stock' => (int) Product::active()->sum('stock'),
            'total_transactions' => Sale::valid()->count(),
            'total_revenue' => (int) $this->confirmedPayments()->sum('payments.amount'),
        ];
    }

    /** Jumlah transaksi valid yang masih perlu ditagih, untuk menu "Transaksi Cepat" di sidebar. */
    public function openSaleCounts(): array
    {
        $open = Sale::valid()
            ->whereIn('payment_status', [SalePaymentStatus::Unpaid->value, SalePaymentStatus::DownPayment->value])
            ->selectRaw('payment_status, COUNT(*) as n')->groupBy('payment_status')->toBase()
            ->pluck('n', 'payment_status');

        $unpaid = (int) ($open[SalePaymentStatus::Unpaid->value] ?? 0);
        $dp = (int) ($open[SalePaymentStatus::DownPayment->value] ?? 0);

        return ['unpaid' => $unpaid, 'dp' => $dp, 'total' => $unpaid + $dp];
    }

    /**
     * Grafik: nilai penjualan (dari tanggal transaksi) dan pendapatan
     * (dari tanggal konfirmasi pembayaran).
     *
     * @param  'daily'|'monthly'  $period
     */
    public function salesChart(string $period = 'daily'): array
    {
        if ($period === 'monthly') {
            $start = now()->startOfMonth()->subMonths(11);
            $keys = collect(range(0, 11))->map(fn ($i) => $start->copy()->addMonths($i)->format('Y-m'));
            $labels = $keys->map(fn ($k) => Carbon::createFromFormat('Y-m-d', $k.'-01')->translatedFormat('M Y'));
            $saleExpr = "DATE_FORMAT(transaction_date, '%Y-%m')";
            $payExpr = "DATE_FORMAT(payments.confirmed_at, '%Y-%m')";
        } else {
            $start = now()->startOfDay()->subDays(29);
            $keys = collect(range(0, 29))->map(fn ($i) => $start->copy()->addDays($i)->format('Y-m-d'));
            $labels = $keys->map(fn ($k) => Carbon::parse($k)->translatedFormat('d M'));
            $saleExpr = 'DATE(transaction_date)';
            $payExpr = 'DATE(payments.confirmed_at)';
        }

        $sales = Sale::valid()->where('transaction_date', '>=', $start)
            ->selectRaw("$saleExpr as k, SUM(total_amount) as total, COUNT(*) as jumlah")
            ->groupBy('k')->get()->keyBy('k');

        $revenue = $this->confirmedPayments()->where('payments.confirmed_at', '>=', $start)
            ->selectRaw("$payExpr as k, SUM(payments.amount) as total")
            ->groupBy('k')->pluck('total', 'k');

        return [
            'period' => $period,
            'labels' => $labels->values(),
            'sales' => $keys->map(fn ($k) => (int) ($sales[$k]->total ?? 0))->values(),
            'transactions' => $keys->map(fn ($k) => (int) ($sales[$k]->jumlah ?? 0))->values(),
            'revenue' => $keys->map(fn ($k) => (int) ($revenue[$k] ?? 0))->values(),
        ];
    }

    public function recentSales(int $limit = 5): Collection
    {
        return Sale::with('customer')->withPaidAmount()
            ->latest('transaction_date')->latest('id')->limit($limit)->get();
    }

    /** Produk stok rendah dan habis (aktif saja). */
    public function stockAlerts(): array
    {
        return [
            'low' => Product::active()->lowStock()->orderBy('stock')->orderBy('name')->get(),
            'out' => Product::active()->outOfStock()->orderBy('name')->get(),
        ];
    }

    /** Jumlah stok setiap produk aktif (untuk tabel ringkas di dashboard). */
    public function stockPerProduct(int $limit = 8): Collection
    {
        return Product::active()->orderBy('stock')->orderBy('name')->limit($limit)->get();
    }

    private function confirmedPayments()
    {
        return Payment::query()
            ->join('sales', 'sales.id', '=', 'payments.sale_id')
            ->where('payments.payment_status', PaymentStatus::Confirmed->value)
            ->where('sales.transaction_status', TransactionStatus::Completed->value);
    }
}

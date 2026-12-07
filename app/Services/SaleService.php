<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\SalePaymentStatus;
use App\Enums\TransactionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Support\Rupiah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Logika transaksi penjualan (PRD 3.4 dan 4.2, 4.7).
 * Semua proses berjalan di dalam database transaction: jika satu langkah
 * gagal, seluruh perubahan (transaksi, item, stok) dibatalkan.
 */
class SaleService
{
    public function __construct(private PaymentService $payments) {}

    /**
     * @param  array{customer_name:string, customer_phone:?string, transaction_date:string,
     *               items:array<int,array{product_id:int,quantity:int}>,
     *               payment_type:?string, payment_method:?string, payment_amount:?int, payment_notes:?string}  $data
     */
    public function create(array $data): Sale
    {
        $items = $this->mergeItems($data['items'] ?? []);
        if ($items === []) {
            throw new BusinessRuleException('Transaksi minimal memiliki satu barang.', 'items');
        }

        // attempts = 3: ulangi otomatis jika terjadi deadlock antar transaksi bersamaan.
        return DB::transaction(function () use ($data, $items) {
            // Kunci baris produk (urut id agar tidak deadlock) supaya stok
            // tidak bisa diubah transaksi lain sampai proses ini selesai.
            $products = Product::whereIn('id', array_keys($items))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $total = 0;
            $lines = [];
            foreach ($items as $productId => $qty) {
                $product = $products->get($productId);
                if (! $product || ! $product->is_active) {
                    throw new BusinessRuleException('Barang yang dipilih tidak tersedia atau sudah nonaktif.', 'items');
                }
                if ($qty > $product->stock) {
                    throw new BusinessRuleException(
                        "Stok {$product->name} tidak mencukupi. Tersedia {$product->stock} unit, diminta {$qty} unit.",
                        'items'
                    );
                }
                // Harga diambil dari database (bukan dari form) dan disimpan sebagai snapshot.
                $subtotal = $product->selling_price * $qty;
                $total += $subtotal;
                $lines[] = compact('product', 'qty', 'subtotal');
            }

            $date = Carbon::parse($data['transaction_date']);
            // Jam diisi waktu sekarang supaya urutan transaksi di hari yang sama tetap jelas.
            if ($date->isToday() || $date->format('H:i:s') === '00:00:00') {
                $date->setTimeFrom(now());
            }

            $sale = new Sale([
                'customer_id' => $this->resolveCustomer($data['customer_name'], $data['customer_phone'] ?? null)->id,
                'transaction_date' => $date,
            ]);
            $sale->invoice_number = $this->nextInvoiceNumber($date);
            $sale->total_amount = $total;
            $sale->transaction_status = TransactionStatus::Completed;
            $sale->payment_status = SalePaymentStatus::Unpaid;
            $sale->save();

            foreach ($lines as $line) {
                $sale->items()->create([
                    'product_id' => $line['product']->id,
                    'product_name' => $line['product']->name,
                    'quantity' => $line['qty'],
                    'selling_price' => $line['product']->selling_price,
                    'subtotal' => $line['subtotal'],
                ]);

                // Pengurangan bersyarat: tetap aman walaupun ada celah lain.
                $affected = Product::whereKey($line['product']->id)
                    ->where('stock', '>=', $line['qty'])
                    ->decrement('stock', $line['qty']);
                if ($affected !== 1) {
                    throw new BusinessRuleException("Stok {$line['product']->name} tidak mencukupi.", 'items');
                }
            }

            // Pembayaran awal (opsional) saat transaksi dibuat.
            $type = PaymentType::tryFrom((string) ($data['payment_type'] ?? ''));
            $amount = match ($type) {
                PaymentType::Unpaid => null,
                PaymentType::Full => $total,   // Lunas: selalu sebesar total dari database.
                default => isset($data['payment_amount']) ? (int) $data['payment_amount'] : null,
            };
            if ($type === PaymentType::DownPayment && $amount !== null && $amount >= $total) {
                throw new BusinessRuleException(
                    'Nominal DP harus kurang dari total '.Rupiah::format($total).'. Pilih "Lunas" jika dibayar penuh.',
                    'payment_amount'
                );
            }
            if (! empty($data['payment_method']) && $amount) {
                $this->payments->create(
                    $sale,
                    PaymentMethod::from($data['payment_method']),
                    $amount,
                    $data['payment_notes'] ?? null,
                );
            }

            return $sale->fresh(['customer', 'items']);
        }, 3);
    }

    /**
     * Pembatalan (PRD 4.7): hanya jika belum ada pembayaran CONFIRMED.
     * Stok dikembalikan dan pembayaran pending (belum ada uang masuk) dihapus.
     */
    public function cancel(Sale $sale, ?string $reason = null): Sale
    {
        return DB::transaction(function () use ($sale, $reason) {
            /** @var Sale $locked */
            $locked = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($locked->isCancelled()) {
                throw new BusinessRuleException('Transaksi ini sudah dibatalkan sebelumnya.');
            }

            $confirmed = $locked->payments()->where('payment_status', PaymentStatus::Confirmed->value)->sum('amount');
            if ($confirmed > 0) {
                throw new BusinessRuleException(
                    'Transaksi tidak dapat dibatalkan karena sudah ada pembayaran terkonfirmasi sebesar '
                    .Rupiah::format($confirmed).'. Pengembalian dana perlu ditangani di luar sistem.'
                );
            }

            $items = $locked->items()->orderBy('product_id')->get();
            Product::whereIn('id', $items->pluck('product_id'))->orderBy('id')->lockForUpdate()->get();
            foreach ($items as $item) {
                Product::whereKey($item->product_id)->increment('stock', $item->quantity);
            }

            $locked->payments()->where('payment_status', PaymentStatus::Pending->value)->delete();

            $locked->transaction_status = TransactionStatus::Cancelled;
            $locked->payment_status = SalePaymentStatus::Unpaid;
            $locked->cancelled_at = now();
            $locked->cancel_reason = $reason;
            $locked->save();

            return $locked;
        }, 3);
    }

    /** Gabungkan baris produk yang sama: [product_id => total qty]. */
    private function mergeItems(array $rows): array
    {
        $merged = [];
        foreach ($rows as $row) {
            $id = (int) ($row['product_id'] ?? 0);
            $qty = (int) ($row['quantity'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            if ($qty <= 0) {
                throw new BusinessRuleException('Jumlah barang harus lebih dari nol.', 'items');
            }
            $merged[$id] = ($merged[$id] ?? 0) + $qty;
        }
        ksort($merged);

        return $merged;
    }

    private function resolveCustomer(string $name, ?string $phone): Customer
    {
        $name = trim($name);
        $phone = $phone !== null && trim($phone) !== '' ? trim($phone) : null;

        if ($phone) {
            $customer = Customer::where('phone', $phone)->first();
            if ($customer) {
                if ($customer->name !== $name) {
                    $customer->update(['name' => $name]);
                }

                return $customer;
            }
        }

        return Customer::create(['name' => $name, 'phone' => $phone]);
    }

    /**
     * Format TRX-YYYYMMDD-XXXX. Dibuat di backend, di dalam transaction
     * dengan kunci baris + UNIQUE index sebagai jaminan tidak ganda.
     */
    private function nextInvoiceNumber(Carbon $date): string
    {
        $prefix = 'TRX-'.$date->format('Ymd').'-';
        $last = Sale::where('invoice_number', 'like', $prefix.'%')
            ->orderByDesc('invoice_number')->lockForUpdate()->value('invoice_number');
        $next = $last ? ((int) substr($last, -4)) + 1 : 1;
        if ($next > 9999) {
            throw new BusinessRuleException('Batas 9999 transaksi per hari sudah tercapai.');
        }

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}

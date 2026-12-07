<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Services\PaymentService;
use App\Services\SaleService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data contoh untuk demo & pengujian. Transaksi dibuat lewat SaleService
 * dan PaymentService supaya stok dan status pembayaran tetap konsisten.
 */
class DemoDataSeeder extends Seeder
{
    public function run(SaleService $sales, PaymentService $payments): void
    {
        if (Product::exists()) {
            $this->command?->info('Data barang sudah ada, data contoh dilewati.');

            return;
        }

        $products = [
            ['LPT-0001', 'Lenovo ThinkPad X260', 'Lenovo', 'Intel Core i5-6300U', '8 GB', '256 GB SSD', 'Bekas', 2_300_000, 2_850_000, 4],
            ['LPT-0002', 'Dell Latitude 7490', 'Dell', 'Intel Core i7-8650U', '16 GB', '512 GB SSD', 'Like New', 4_200_000, 5_100_000, 3],
            ['LPT-0003', 'HP EliteBook 840 G5', 'HP', 'Intel Core i5-8350U', '8 GB', '256 GB SSD', 'Bekas', 3_300_000, 3_950_000, 5],
            ['LPT-0004', 'ASUS VivoBook 14 A416', 'ASUS', 'Intel Core i3-1115G4', '8 GB', '512 GB SSD', 'Like New', 3_600_000, 4_300_000, 2],
            ['LPT-0005', 'Acer Aspire 5 A514', 'Acer', 'Intel Core i5-1135G7', '8 GB', '512 GB SSD', 'Bekas', 4_000_000, 4_750_000, 3],
            ['LPT-0006', 'MacBook Air M1 2020', 'Apple', 'Apple M1', '8 GB', '256 GB SSD', 'Like New', 7_800_000, 9_200_000, 2],
            ['LPT-0007', 'Lenovo IdeaPad Slim 3', 'Lenovo', 'AMD Ryzen 5 5500U', '8 GB', '512 GB SSD', 'Bekas', 4_100_000, 4_900_000, 4],
            ['LPT-0008', 'Dell Inspiron 3480', 'Dell', 'Intel Core i3-8145U', '4 GB', '1 TB HDD', 'Minus', 1_700_000, 2_150_000, 1],
            ['LPT-0009', 'HP ProBook 440 G6', 'HP', 'Intel Core i5-8265U', '8 GB', '256 GB SSD', 'Bekas', 3_100_000, 3_700_000, 3],
            ['LPT-0010', 'Toshiba Portege Z30', 'Toshiba', 'Intel Core i5-4300U', '4 GB', '128 GB SSD', 'Minus', 1_300_000, 1_650_000, 2],
        ];

        foreach ($products as [$code, $name, $brand, $cpu, $ram, $storage, $cond, $buy, $sell, $stock]) {
            Product::create([
                'product_code' => $code, 'name' => $name, 'brand' => $brand, 'processor' => $cpu,
                'ram' => $ram, 'storage' => $storage, 'condition' => $cond,
                'purchase_price' => $buy, 'selling_price' => $sell, 'stock' => $stock,
                'description' => "Unit {$cond}, sudah dicek teknisi. Garansi toko 1 bulan.",
            ]);
        }

        $id = fn (string $code) => Product::where('product_code', $code)->value('id');

        // [hari lalu, pelanggan, telepon, [[kode, qty]], [[metode, nominal|'full', ...]]]
        $scenarios = [
            [55, 'Budi Santoso', '081234567801', [['LPT-0003', 1]], [['CASH', 'full']]],
            [41, 'Siti Aminah', '081234567802', [['LPT-0001', 1]], [['QRIS', 'full']]],
            [33, 'Andi Wijaya', '081234567803', [['LPT-0007', 1]], [['VA', 2_000_000], ['CASH', 'rest']]],
            [24, 'Rina Kartika', null, [['LPT-0009', 1], ['LPT-0010', 1]], [['CASH', 'full']]],
            [16, 'Dewi Lestari', '081234567805', [['LPT-0002', 1]], [['VA', 'full']]],
            [9, 'Fajar Nugroho', '081234567806', [['LPT-0005', 1]], [['CASH', 1_500_000]]],
            [5, 'Agus Salim', '081234567807', [['LPT-0004', 1]], [['QRIS', 'full']]],
            [3, 'Maya Putri', '081234567808', [['LPT-0001', 1]], []],
            [1, 'Hendra Gunawan', '081234567809', [['LPT-0003', 1]], [['CASH', 'full']]],
            [0, 'Lina Marlina', '081234567810', [['LPT-0007', 1]], [['QRIS', 2_000_000, 'pending']]],
        ];

        foreach ($scenarios as [$daysAgo, $customer, $phone, $items, $pays]) {
            $date = now()->subDays($daysAgo);
            $sale = $sales->create([
                'customer_name' => $customer,
                'customer_phone' => $phone,
                'transaction_date' => $date->format('Y-m-d'),
                'items' => array_map(fn ($i) => ['product_id' => $id($i[0]), 'quantity' => $i[1]], $items),
            ]);

            foreach ($pays as $p) {
                $sale->refresh();
                $amount = match ($p[1]) {
                    'full' => $sale->total_amount,
                    'rest' => $sale->remainingAmount(),
                    default => $p[1],
                };
                $payment = $payments->create($sale, PaymentMethod::from($p[0]), $amount, 'Data contoh');
                if (($p[2] ?? null) !== 'pending' && $payment->isPending()) {
                    $payment = $payments->confirm($payment);
                }
                $this->backdate($payment, $date);
            }
        }

        // Satu transaksi dibatalkan (stok kembali, tidak masuk laporan).
        $cancelled = $sales->create([
            'customer_name' => 'Rudi Hartono',
            'customer_phone' => '081234567811',
            'transaction_date' => now()->subDays(12)->format('Y-m-d'),
            'items' => [['product_id' => $id('LPT-0006'), 'quantity' => 1]],
        ]);
        $sales->cancel($cancelled, 'Pelanggan batal membeli (data contoh).');

        $this->command?->info('Data contoh: '.Product::count().' barang, '.Sale::count().' transaksi.');
    }

    /** Samakan tanggal pembayaran contoh dengan tanggal transaksinya (hanya untuk seed). */
    private function backdate(Payment $payment, Carbon $date): void
    {
        $at = $date->copy()->setTime(rand(9, 19), rand(0, 59));
        $payment->forceFill([
            'payment_date' => $at,
            'confirmed_at' => $payment->confirmed_at ? $at : null,
            'created_at' => $at,
        ])->saveQuietly();
    }
}

<?php

namespace Tests;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function admin(): User
    {
        return User::factory()->create();
    }

    /** Produk Lenovo ThinkPad T480 sesuai Test Case 1 PRD. */
    protected function t480(int $stock = 5): Product
    {
        return Product::factory()->create([
            'product_code' => 'LPT-T480',
            'name' => 'Lenovo ThinkPad T480',
            'brand' => 'Lenovo',
            'purchase_price' => 2_500_000,
            'selling_price' => 3_000_000,
            'stock' => $stock,
        ]);
    }

    protected function saleData(Product $product, int $qty, array $extra = []): array
    {
        return $extra + [
            'customer_name' => 'Pembeli Uji',
            'customer_phone' => '081200000000',
            'transaction_date' => now()->format('Y-m-d'),
            'items' => [['product_id' => $product->id, 'quantity' => $qty]],
        ];
    }

    protected function latestSale(): Sale
    {
        return Sale::latest('id')->firstOrFail();
    }
}

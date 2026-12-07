<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Test Case 1-9 dari PRD bagian 10, dijalankan lewat HTTP seperti admin
 * memakai aplikasi. Jalankan: php artisan test
 */
class PrdTestCasesTest extends TestCase
{
    use RefreshDatabase;

    private function saleWithTotal6jt(): Sale
    {
        $product = $this->t480(5);
        $this->post(route('sales.store'), $this->saleData($product, 2));

        return $this->latestSale();
    }

    private function pay(Sale $sale, string $method, int $amount)
    {
        return $this->post(route('payments.store', $sale), ['payment_method' => $method, 'amount' => (string) $amount]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    public function test_tc1_tambah_barang(): void
    {
        $this->post(route('products.store'), [
            'name' => 'Lenovo ThinkPad T480', 'brand' => 'Lenovo',
            'processor' => 'Intel Core i5', 'ram' => '8 GB', 'storage' => '256 GB SSD', 'condition' => 'Bekas',
            'purchase_price' => 'Rp2.500.000', 'selling_price' => '3.000.000', 'stock' => 5, 'is_active' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', ['product_code' => 'LPT-0001', 'purchase_price' => 2_500_000, 'selling_price' => 3_000_000, 'stock' => 5]);
        $this->get(route('products.index'))->assertSee('Lenovo ThinkPad T480');
        $this->getJson(route('api.dashboard.summary'))
            ->assertJsonPath('data.total_products', 1)
            ->assertJsonPath('data.total_stock', 5);
    }

    public function test_tc2_transaksi_penjualan(): void
    {
        $product = $this->t480(5);
        $this->post(route('sales.store'), $this->saleData($product, 2))->assertSessionHasNoErrors();

        $sale = $this->latestSale();
        $this->assertSame(6_000_000, $sale->total_amount);
        $this->assertMatchesRegularExpression('/^TRX-\d{8}-\d{4}$/', $sale->invoice_number);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame('BELUM_LUNAS', $sale->payment_status->value);
    }

    public function test_tc3_pembayaran_cash_menjadi_dp(): void
    {
        $sale = $this->saleWithTotal6jt();
        $this->pay($sale, 'CASH', 2_000_000)->assertSessionHasNoErrors();

        $sale->refresh();
        $this->assertSame(2_000_000, $sale->paidAmount());
        $this->assertSame(4_000_000, $sale->remainingAmount());
        $this->assertSame('DP', $sale->payment_status->value);
    }

    public function test_tc4_virtual_account_pending_lalu_dikonfirmasi(): void
    {
        $sale = $this->saleWithTotal6jt();
        $this->pay($sale, 'VA', 2_000_000);
        $payment = Payment::firstOrFail();

        $this->get(route('payments.show', $payment))
            ->assertOk()->assertSee('SIMULASI')->assertSee('Nomor Virtual Account (dummy)');
        $this->assertMatchesRegularExpression('/^8808\d{12}$/', $payment->reference_number);
        // Belum dikonfirmasi: belum dihitung
        $this->assertSame('BELUM_LUNAS', $sale->fresh()->payment_status->value);
        $this->assertSame(0, $sale->fresh()->paidAmount());

        $this->post(route('payments.confirm', $payment))->assertSessionHasNoErrors();
        $this->assertSame('CONFIRMED', $payment->fresh()->payment_status->value);
        $this->assertSame('DP', $sale->fresh()->payment_status->value);
    }

    public function test_tc5_qris_dummy_lalu_dikonfirmasi(): void
    {
        $sale = $this->saleWithTotal6jt();
        $this->pay($sale, 'QRIS', 2_000_000);
        $payment = Payment::firstOrFail();

        $this->get(route('payments.show', $payment))
            ->assertOk()->assertSee('SIMULASI')->assertSee('Rp2.000.000')->assertSee('tidak dapat dipindai');

        $this->post(route('payments.confirm', $payment));
        $this->assertSame('DP', $sale->fresh()->payment_status->value);
    }

    public function test_tc6_pelunasan(): void
    {
        $sale = $this->saleWithTotal6jt();
        $this->pay($sale, 'QRIS', 2_000_000);
        $this->post(route('payments.confirm', Payment::firstOrFail()));
        $this->pay($sale, 'CASH', 4_000_000)->assertSessionHasNoErrors();

        $sale->refresh();
        $this->assertSame(6_000_000, $sale->paidAmount());
        $this->assertSame(0, $sale->remainingAmount());
        $this->assertSame('LUNAS', $sale->payment_status->value);
        $this->assertSame(2, $sale->payments()->count());
    }

    public function test_tc7_pembayaran_melebihi_sisa_ditolak(): void
    {
        $sale = $this->saleWithTotal6jt();
        $this->pay($sale, 'CASH', 2_000_000);

        $this->pay($sale, 'CASH', 5_000_000)->assertSessionHasErrors('amount');
        $this->assertStringContainsString('melebihi sisa', session('errors')->first('amount'));
        $this->assertSame(1, Payment::count());
        $this->assertSame(2_000_000, $sale->fresh()->paidAmount());
    }

    public function test_tc8_stok_tidak_mencukupi_ditolak(): void
    {
        $product = $this->t480(3);
        $this->post(route('sales.store'), $this->saleData($product, 5))->assertSessionHasErrors('items');

        $this->assertStringContainsString('tidak mencukupi', session('errors')->first('items'));
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame(0, Sale::count());
    }

    public function test_tc9_pembatalan_mengembalikan_stok_dan_keluar_dari_laporan(): void
    {
        $product = $this->t480(5);
        $this->post(route('sales.store'), $this->saleData($product, 2));
        $sale = $this->latestSale();

        $this->put(route('sales.cancel', $sale), ['cancel_reason' => 'Uji'])->assertSessionHasNoErrors();
        $this->assertSame('DIBATALKAN', $sale->fresh()->transaction_status->value);
        $this->assertSame(5, $product->fresh()->stock);
        $this->getJson(route('api.reports.sales'))
            ->assertJsonPath('summary.transactions', 0)
            ->assertJsonCount(0, 'data');
    }

    public function test_tc9_transaksi_dengan_pembayaran_terkonfirmasi_tidak_bisa_dibatalkan(): void
    {
        $sale = $this->saleWithTotal6jt();
        $this->pay($sale, 'CASH', 1_000_000);

        $this->put(route('sales.cancel', $sale))->assertSessionHasErrors('general');
        $this->assertStringContainsString('Pengembalian dana', session('errors')->first('general'));
        $this->assertSame('SELESAI', $sale->fresh()->transaction_status->value);
        $this->assertSame(3, Product::first()->stock);
    }
}

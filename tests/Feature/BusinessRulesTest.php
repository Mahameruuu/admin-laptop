<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Aturan bisnis tambahan dari PRD (3.2 - 3.6, 5.4). */
class BusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    public function test_transaksi_atomik_jika_satu_barang_kurang_tidak_ada_yang_berubah(): void
    {
        $a = $this->t480(5);
        $b = Product::factory()->create(['stock' => 1]);

        $this->post(route('sales.store'), $this->saleData($a, 2, [
            'items' => [['product_id' => $a->id, 'quantity' => 2], ['product_id' => $b->id, 'quantity' => 3]],
        ]))->assertSessionHasErrors('items');

        $this->assertSame(5, $a->fresh()->stock);
        $this->assertSame(1, $b->fresh()->stock);
        $this->assertSame(0, Sale::count());
    }

    public function test_harga_dari_database_bukan_dari_form_dan_disimpan_sebagai_snapshot(): void
    {
        $p = $this->t480(5);
        $this->post(route('sales.store'), $this->saleData($p, 1, [
            'items' => [['product_id' => $p->id, 'quantity' => 1, 'selling_price' => 1]],
        ]));
        $p->update(['selling_price' => 9_999_000]);

        $item = $this->latestSale()->items()->first();
        $this->assertSame(3_000_000, $item->selling_price);
        $this->assertSame(3_000_000, $this->latestSale()->total_amount);
    }

    public function test_jumlah_nol_dan_barang_nonaktif_ditolak(): void
    {
        $p = $this->t480(5);
        $this->post(route('sales.store'), $this->saleData($p, 0))->assertSessionHasErrors('items.0.quantity');

        $p->update(['is_active' => false]);
        $this->post(route('sales.store'), $this->saleData($p, 1))->assertSessionHasErrors('items.0.product_id');
        $this->assertSame(0, Sale::count());
    }

    public function test_nomor_transaksi_unik_dan_berurutan_per_hari(): void
    {
        $p = $this->t480(10);
        $this->post(route('sales.store'), $this->saleData($p, 1));
        $this->post(route('sales.store'), $this->saleData($p, 1));

        $numbers = Sale::orderBy('id')->pluck('invoice_number');
        $prefix = 'TRX-'.now()->format('Ymd').'-';
        $this->assertSame([$prefix.'0001', $prefix.'0002'], $numbers->all());
    }

    public function test_pembayaran_pending_tidak_dihitung_pendapatan_dan_tidak_bisa_dikonfirmasi_dua_kali(): void
    {
        $p = $this->t480(5);
        $this->post(route('sales.store'), $this->saleData($p, 2));
        $sale = $this->latestSale();
        $this->post(route('payments.store', $sale), ['payment_method' => 'VA', 'amount' => '2000000']);
        $payment = Payment::firstOrFail();

        $this->getJson(route('api.dashboard.summary'))->assertJsonPath('data.total_revenue', 0);

        $this->post(route('payments.confirm', $payment))->assertSessionHasNoErrors();
        $this->post(route('payments.confirm', $payment))->assertSessionHasErrors('general');
        $this->getJson(route('api.dashboard.summary'))->assertJsonPath('data.total_revenue', 2_000_000);
    }

    public function test_pending_ikut_membatasi_nominal_baru(): void
    {
        $p = $this->t480(5);
        $this->post(route('sales.store'), $this->saleData($p, 2));
        $sale = $this->latestSale();
        $this->post(route('payments.store', $sale), ['payment_method' => 'QRIS', 'amount' => '5000000']);

        // sisa 6jt, pending 5jt -> pembayaran 2jt harus ditolak
        $this->post(route('payments.store', $sale), ['payment_method' => 'CASH', 'amount' => '2000000'])
            ->assertSessionHasErrors('amount');
        $this->assertSame(1, Payment::count());
    }

    public function test_pembayaran_terkonfirmasi_tidak_bisa_dihapus_pending_bisa(): void
    {
        $p = $this->t480(5);
        $this->post(route('sales.store'), $this->saleData($p, 2));
        $sale = $this->latestSale();
        $this->post(route('payments.store', $sale), ['payment_method' => 'CASH', 'amount' => '1000000']);
        $this->post(route('payments.store', $sale), ['payment_method' => 'VA', 'amount' => '1000000']);
        [$cash, $va] = [Payment::where('payment_method', 'CASH')->first(), Payment::where('payment_method', 'VA')->first()];

        $this->delete(route('payments.destroy', $cash))->assertSessionHasErrors('general');
        $this->delete(route('payments.destroy', $va))->assertSessionHasNoErrors();
        $this->assertSame(1, Payment::count());
    }

    public function test_hapus_barang_tanpa_transaksi_permanen_dengan_transaksi_dinonaktifkan(): void
    {
        $unused = Product::factory()->create();
        $sold = $this->t480(5);
        $this->post(route('sales.store'), $this->saleData($sold, 1));

        $this->delete(route('products.destroy', $unused));
        $this->delete(route('products.destroy', $sold));

        $this->assertDatabaseMissing('products', ['id' => $unused->id]);
        $this->assertDatabaseHas('products', ['id' => $sold->id, 'is_active' => false]);
    }

    public function test_validasi_barang_ram_storage_dari_daftar_dan_tidak_negatif(): void
    {
        $this->post(route('products.store'), [
            'name' => 'X', 'brand' => 'X', 'processor' => 'X', 'ram' => 'X', 'storage' => 'X',
            'condition' => 'Bekas', 'purchase_price' => '-1', 'selling_price' => '-5', 'stock' => -1,
        ])->assertSessionHasErrors(['ram', 'storage', 'purchase_price', 'selling_price', 'stock']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_kode_barang_otomatis_berurutan_dan_tidak_bisa_diisi_manual(): void
    {
        Product::factory()->create(['product_code' => 'LPT-0007']);
        $data = [
            'product_code' => 'KODE-MANUAL', 'name' => 'Dell Latitude 7490', 'brand' => 'Dell',
            'processor' => 'Intel Core i7', 'ram' => '16 GB', 'storage' => '512 GB SSD', 'condition' => 'Bekas',
            'purchase_price' => '4.000.000', 'selling_price' => '5.000.000', 'stock' => 1,
        ];

        $this->get(route('products.create'))->assertSee('LPT-0008');

        $this->post(route('products.store'), $data)->assertSessionHasNoErrors();
        $this->post(route('products.store'), $data)->assertSessionHasNoErrors();
        $this->postJson(route('api.products.store'), $data)->assertCreated()->assertJsonPath('data.product_code', 'LPT-0010');

        $this->assertDatabaseMissing('products', ['product_code' => 'KODE-MANUAL']);
        $this->assertSame(['LPT-0007', 'LPT-0008', 'LPT-0009', 'LPT-0010'],
            Product::orderBy('id')->pluck('product_code')->all());

        // Saat edit, kode yang dikirim diabaikan.
        $p = Product::where('product_code', 'LPT-0008')->first();
        $this->put(route('products.update', $p), ['product_code' => 'LPT-9999'] + $data)->assertSessionHasNoErrors();
        $this->assertSame('LPT-0008', $p->fresh()->product_code);
    }

    public function test_ram_dan_storage_lama_di_luar_daftar_tetap_bisa_disimpan_saat_edit(): void
    {
        $p = Product::factory()->create(['ram' => '6 GB', 'storage' => '64 GB eMMC']);
        $data = $p->only(['name', 'brand', 'processor', 'ram', 'storage', 'condition', 'purchase_price', 'selling_price', 'stock']);

        $this->get(route('products.edit', $p))->assertSee('6 GB')->assertSee('64 GB eMMC');
        $this->put(route('products.update', $p), $data)->assertSessionHasNoErrors();
        $this->put(route('products.update', $p), ['ram' => '3 GB', 'storage' => '32 GB eMMC'] + $data)
            ->assertSessionHasErrors(['ram', 'storage']);
    }

    public function test_processor_ada_daftar_pilihan_tapi_tetap_boleh_diketik_bebas(): void
    {
        Product::factory()->create(['processor' => 'Intel Core i9-13980HX']);

        $this->get(route('products.create'))
            ->assertSee('id="processor-list"', false)
            ->assertSee('<option value="AMD Ryzen 5 5500U">', false)
            ->assertSee('<option value="Intel Core i9-13980HX">', false);

        $this->post(route('products.store'), [
            'name' => 'Laptop Uji', 'brand' => 'Lenovo', 'processor' => 'Qualcomm Snapdragon X Elite',
            'ram' => '16 GB', 'storage' => '512 GB SSD', 'condition' => 'Like New',
            'purchase_price' => '1', 'selling_price' => '2', 'stock' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('products', ['processor' => 'Qualcomm Snapdragon X Elite']);
    }

    public function test_menu_perlu_ditagih_dan_filter_status_riwayat(): void
    {
        $p = $this->t480(10);
        $this->post(route('sales.store'), $this->saleData($p, 1, ['payment_type' => 'BELUM_BAYAR']));
        $unpaid = $this->latestSale();
        $this->post(route('sales.store'), $this->saleData($p, 1, ['payment_type' => 'DP', 'payment_method' => 'CASH', 'payment_amount' => '1.000.000']));
        $dp = $this->latestSale();
        $this->post(route('sales.store'), $this->saleData($p, 1, ['payment_type' => 'LUNAS', 'payment_method' => 'CASH']));
        $paid = $this->latestSale();
        $this->post(route('sales.store'), $this->saleData($p, 1, ['payment_type' => 'BELUM_BAYAR']));
        $cancelled = $this->latestSale();
        $this->put(route('sales.cancel', $cancelled), ['cancel_reason' => 'uji'])->assertSessionHasNoErrors();

        $this->assertSame(['unpaid' => 1, 'dp' => 1, 'total' => 2], app(\App\Services\DashboardService::class)->openSaleCounts());
        $this->get(route('dashboard'))->assertSee('Perlu Ditagih')->assertSee(route('sales.index', ['status' => 'tagihan']));

        $cek = fn (string $status, array $ada, array $tidak) => tap($this->get(route('sales.index', ['status' => $status]))->assertOk(),
            function ($r) use ($ada, $tidak) {
                foreach ($ada as $s) { $r->assertSee($s->invoice_number); }
                foreach ($tidak as $s) { $r->assertDontSee($s->invoice_number); }
            });
        $cek('tagihan', [$unpaid, $dp], [$paid, $cancelled]);
        $cek('belum_lunas', [$unpaid], [$dp, $paid, $cancelled]);
        $cek('dp', [$dp], [$unpaid, $paid, $cancelled]);
        $cek('lunas', [$paid], [$unpaid, $dp, $cancelled]);
        $cek('dibatalkan', [$cancelled], [$unpaid, $dp, $paid]);
        $this->get(route('sales.index', ['status' => 'ngawur']))->assertSessionHasErrors('status');
    }

    public function test_status_pembayaran_lunas_dp_dan_belum_bayar_saat_transaksi_dibuat(): void
    {
        $p = $this->t480(10); // Rp3.000.000 per unit

        $this->get(route('sales.create'))->assertOk()
            ->assertSee('Status Pembayaran')
            ->assertSeeInOrder(['name="payment_type"', 'value="LUNAS" selected', 'Lunas', 'value="DP"', 'DP (uang muka)', 'value="BELUM_BAYAR"', 'Belum Bayar'], false);

        // Lunas: nominal dari form diabaikan, selalu = total dari database.
        $this->post(route('sales.store'), $this->saleData($p, 2, ['payment_type' => 'LUNAS', 'payment_method' => 'CASH', 'payment_amount' => '1']))
            ->assertSessionHasNoErrors();
        $sale = $this->latestSale();
        $this->assertSame('LUNAS', $sale->payment_status->value);
        $this->assertSame(6_000_000, (int) $sale->payments()->sum('amount'));

        // DP: wajib isi nominal, dan harus kurang dari total.
        $this->post(route('sales.store'), $this->saleData($p, 1, ['payment_type' => 'DP', 'payment_method' => 'CASH']))
            ->assertSessionHasErrors('payment_amount');
        $this->post(route('sales.store'), $this->saleData($p, 1, ['payment_type' => 'DP', 'payment_method' => 'CASH', 'payment_amount' => '3.000.000']))
            ->assertSessionHasErrors('payment_amount');
        $this->post(route('sales.store'), $this->saleData($p, 1, ['payment_type' => 'DP', 'payment_method' => 'CASH', 'payment_amount' => '1.000.000']))
            ->assertSessionHasNoErrors();
        $this->assertSame('DP', $this->latestSale()->payment_status->value);

        // Belum Bayar: metode & nominal diabaikan, tidak ada pembayaran.
        $this->post(route('sales.store'), $this->saleData($p, 1, ['payment_type' => 'BELUM_BAYAR', 'payment_method' => 'CASH', 'payment_amount' => '500.000']))
            ->assertSessionHasNoErrors();
        $sale = $this->latestSale();
        $this->assertSame('BELUM_LUNAS', $sale->payment_status->value);
        $this->assertSame(0, $sale->payments()->count());

        // Lunas / DP wajib memilih metode.
        $this->post(route('sales.store'), $this->saleData($p, 1, ['payment_type' => 'LUNAS']))->assertSessionHasErrors('payment_method');

        // Stok: 10 - 2 - 1 - 1 = 6 (transaksi yang ditolak tidak mengurangi stok).
        $this->assertSame(6, $p->fresh()->stock);
    }

    public function test_nota_transaksi_a4_dan_struk(): void
    {
        config(['store.address' => 'Jl. Uji No. 1', 'store.phone' => '0812-0000']);
        $p = $this->t480(10);
        $this->post(route('sales.store'), $this->saleData($p, 2, [
            'customer_name' => 'Budi <script>', 'payment_type' => 'DP', 'payment_method' => 'CASH', 'payment_amount' => '1.000.000',
        ]))->assertSessionHasNoErrors();
        $sale = $this->latestSale();
        $this->post(route('payments.store', $sale), ['payment_method' => 'QRIS', 'amount' => '500.000']); // pending

        $this->get(route('sales.show', $sale))->assertSee(route('sales.receipt', $sale));

        $this->get(route('sales.receipt', $sale))->assertOk()
            ->assertSee('NOTA PENJUALAN')
            ->assertSee($sale->invoice_number)
            ->assertSee('Jl. Uji No. 1')
            ->assertSee('Budi &lt;script&gt;', false)
            ->assertSee('LPT-T480')
            ->assertSeeInOrder(['Total', 'Rp6.000.000', 'Dibayar', 'Rp1.000.000', 'Sisa', 'Rp5.000.000'])
            ->assertSee('menunggu konfirmasi')
            ->assertSee('DP');

        $this->get(route('sales.receipt', [$sale, 'format' => 'struk']))->assertOk()
            ->assertSee('STRUK PENJUALAN')
            ->assertSee('80mm auto');

        $this->get(route('sales.receipt', [$sale, 'format' => 'pdf']))->assertSessionHasErrors('format');
        auth()->logout();
        $this->get(route('sales.receipt', $sale))->assertRedirect(route('login'));
    }

    public function test_laporan_filter_periode_dan_ringkasan(): void
    {
        $p = $this->t480(10);
        $this->post(route('sales.store'), $this->saleData($p, 1, ['transaction_date' => now()->subDays(40)->format('Y-m-d')]));
        $this->post(route('sales.store'), $this->saleData($p, 2));
        $this->post(route('payments.store', $this->latestSale()), ['payment_method' => 'CASH', 'amount' => '1000000']);

        $json = $this->getJson(route('api.reports.sales', ['date_from' => now()->subDays(7)->format('Y-m-d'), 'date_to' => now()->format('Y-m-d')]))
            ->assertOk()->json('summary');

        $this->assertSame(1, $json['transactions']);
        $this->assertSame(2, $json['items_sold']);
        $this->assertSame(6_000_000, $json['total_sales']);
        $this->assertSame(1_000_000, $json['total_received']);
        $this->assertSame(5_000_000, $json['total_remaining']);
    }
}

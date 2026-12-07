<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pengujian keamanan dasar. */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_halaman_admin_wajib_login(): void
    {
        foreach (['/', '/products', '/stock', '/sales', '/sales/create', '/reports', '/profile'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
        $this->getJson('/api/products')->assertUnauthorized();
        $this->postJson('/api/sales', [])->assertUnauthorized();
    }

    public function test_login_salah_dibatasi_setelah_5_percobaan(): void
    {
        $user = User::factory()->create(['username' => 'ariska']);
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['username' => 'ariska', 'password' => 'salah'])
                ->assertSessionHasErrors(['username' => 'Username atau password salah.']);
        }
        // Percobaan ke-6, meskipun password benar, tetap dikunci sementara.
        $this->post(route('login.store'), ['username' => 'ariska', 'password' => 'password'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('username'));
        unset($user);
    }

    public function test_login_berhasil_dan_logout(): void
    {
        $user = User::factory()->create();
        $this->post(route('login.store'), ['username' => $user->username, 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_akun_admin_dari_seeder_bisa_login_dengan_username(): void
    {
        config(['store.admin' => ['name' => 'Ariska', 'username' => 'ariska', 'email' => null, 'password' => 'ariska@12345']]);
        $this->seed(\Database\Seeders\AdminSeeder::class);

        $this->post(route('login.store'), ['username' => 'ariska', 'password' => 'salah'])->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->post(route('login.store'), ['username' => 'ariska', 'password' => 'ariska@12345'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertNotSame('ariska@12345', User::first()->getRawOriginal('password'));
    }

    public function test_password_lemah_ditolak_saat_ganti_password(): void
    {
        $this->actingAs(User::factory()->create());
        $this->put(route('profile.password'), [
            'current_password' => 'password', 'password' => 'ariska12345', 'password_confirmation' => 'ariska12345',
        ])->assertSessionHasErrors('password'); // tanpa simbol
    }

    public function test_password_tersimpan_dalam_bentuk_hash(): void
    {
        $user = User::factory()->create(['password' => 'RahasiaKuat123']);
        $this->assertNotSame('RahasiaKuat123', $user->getRawOriginal('password'));
        $this->assertStringStartsWith('$2y$', $user->getRawOriginal('password'));
    }

    public function test_header_keamanan_terpasang(): void
    {
        $this->get(route('login'))
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('X-Powered-By');
        $csp = $this->get(route('login'))->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
    }

    public function test_input_html_di_escape_mencegah_xss(): void
    {
        $this->actingAs(User::factory()->create());
        $p = Product::factory()->create(['name' => '<script>alert(1)</script>', 'description' => '<img src=x onerror=alert(1)>']);

        $this->get(route('products.show', $p))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<img src=x onerror', false);
    }

    public function test_pencarian_dengan_karakter_sql_aman(): void
    {
        $this->actingAs(User::factory()->create());
        Product::factory()->create(['name' => 'Laptop A']);

        $this->get('/products?q='.urlencode("' OR 1=1 --"))->assertOk()->assertSee('Barang tidak ditemukan');
        $this->get('/products?q='.urlencode('%'))->assertOk()->assertSee('Barang tidak ditemukan');
    }

    public function test_filter_dengan_nilai_tidak_valid_ditolak(): void
    {
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/reports/sales?payment_method=BITCOIN')->assertUnprocessable();
        $this->getJson('/api/dashboard/sales-chart?period=hourly')->assertUnprocessable();
    }

    public function test_api_tidak_membocorkan_nama_class_saat_data_tidak_ada(): void
    {
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/products/999999')->assertNotFound()->assertExactJson(['message' => 'Data tidak ditemukan.']);
    }

    public function test_status_dan_total_transaksi_tidak_bisa_diisi_dari_form(): void
    {
        $this->actingAs(User::factory()->create());
        $p = $this->t480(5);
        $this->post(route('sales.store'), $this->saleData($p, 1, [
            'total_amount' => 1, 'payment_status' => 'LUNAS', 'invoice_number' => 'TRX-HACK',
        ]));
        $sale = $this->latestSale();
        $this->assertSame(3_000_000, $sale->total_amount);
        $this->assertSame('BELUM_LUNAS', $sale->payment_status->value);
        $this->assertNotSame('TRX-HACK', $sale->invoice_number);
    }

    public function test_csv_export_mencegah_formula_injection(): void
    {
        $this->actingAs(User::factory()->create());
        $p = $this->t480(5);
        $this->post(route('sales.store'), $this->saleData($p, 1, ['customer_name' => '=HYPERLINK("http://evil")']));

        $csv = $this->get(route('reports.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }
}

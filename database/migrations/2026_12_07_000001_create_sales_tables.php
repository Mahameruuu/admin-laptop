<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel utama sistem penjualan laptop bekas (PRD bagian 5.2).
 *
 * Uang disimpan sebagai BIGINT UNSIGNED dalam rupiah (tanpa desimal) supaya
 * tidak ada pembulatan float. Kolom UNSIGNED juga menolak angka negatif
 * di level database (strict mode), sebagai pengaman kedua setelah validasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('product_code', 30)->unique();
            $table->string('name', 150);
            $table->string('brand', 50)->index();
            $table->string('processor', 100);
            $table->string('ram', 30);
            $table->string('storage', 50);
            $table->string('condition', 20)->index();
            $table->unsignedBigInteger('purchase_price');
            $table->unsignedBigInteger('selling_price');
            $table->unsignedInteger('stock')->default(0);
            $table->text('description')->nullable();
            // Soft delete: produk yang punya riwayat transaksi hanya dinonaktifkan.
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('phone', 20)->nullable()->index();
            $table->timestamps();
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 30)->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('transaction_date')->index();
            $table->unsignedBigInteger('total_amount');
            $table->string('transaction_status', 15)->default('SELESAI')->index();
            $table->string('payment_status', 15)->default('BELUM_LUNAS')->index();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            // restrict: produk yang sudah terjual tidak bisa dihapus permanen.
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            // Snapshot saat transaksi: perubahan produk tidak mengubah riwayat.
            $table->string('product_name', 150);
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('selling_price');
            $table->unsignedBigInteger('subtotal');
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->dateTime('payment_date');
            $table->unsignedBigInteger('amount');
            $table->string('payment_method', 10)->index();
            $table->string('payment_status', 10)->default('PENDING');
            // Hanya identitas simulasi (nomor VA dummy / ref QRIS dummy).
            $table->string('reference_number', 40)->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['sale_id', 'payment_status']);
        });

        // CHECK constraint (MySQL 8 / MariaDB 10.2+) sebagai lapisan pengaman terakhir.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE products ADD CONSTRAINT chk_products_condition CHECK (`condition` IN ('Like New','Bekas','Minus'))");
            DB::statement('ALTER TABLE sale_items ADD CONSTRAINT chk_sale_items_qty CHECK (quantity > 0)');
            DB::statement('ALTER TABLE sale_items ADD CONSTRAINT chk_sale_items_subtotal CHECK (subtotal = quantity * selling_price)');
            DB::statement('ALTER TABLE sales ADD CONSTRAINT chk_sales_total CHECK (total_amount > 0)');
            DB::statement("ALTER TABLE sales ADD CONSTRAINT chk_sales_trx_status CHECK (transaction_status IN ('SELESAI','DIBATALKAN'))");
            DB::statement("ALTER TABLE sales ADD CONSTRAINT chk_sales_pay_status CHECK (payment_status IN ('BELUM_LUNAS','DP','LUNAS'))");
            DB::statement('ALTER TABLE payments ADD CONSTRAINT chk_payments_amount CHECK (amount > 0)');
            DB::statement("ALTER TABLE payments ADD CONSTRAINT chk_payments_method CHECK (payment_method IN ('CASH','VA','QRIS'))");
            DB::statement("ALTER TABLE payments ADD CONSTRAINT chk_payments_status CHECK (payment_status IN ('PENDING','CONFIRMED'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('products');
    }
};

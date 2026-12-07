<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class ProductService
{
    /**
     * PRD 3.2: barang yang sudah pernah dijual tidak boleh dihapus permanen,
     * cukup dinonaktifkan (soft delete lewat kolom is_active).
     *
     * @return 'deleted'|'deactivated'
     */
    public function delete(Product $product): string
    {
        return DB::transaction(function () use ($product) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();

            if ($locked->hasTransactions()) {
                $locked->update(['is_active' => false]);

                return 'deactivated';
            }

            try {
                $locked->delete();
            } catch (QueryException) {
                // Foreign key RESTRICT menolak: ternyata sudah ada transaksi.
                $locked->update(['is_active' => false]);

                return 'deactivated';
            }

            return 'deleted';
        });
    }

    /**
     * Simpan barang baru dengan kode otomatis berurutan (LPT-0001, LPT-0002, ...).
     * Kode tidak pernah diambil dari input. Jika dua admin menyimpan bersamaan dan
     * kodenya bentrok, unique index menolak salah satunya lalu kode dihitung ulang.
     */
    public function create(array $data): Product
    {
        unset($data['product_code']);

        for ($attempt = 1; ; $attempt++) {
            try {
                return Product::create(['product_code' => $this->nextCode()] + $data);
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 5) {
                    throw $e;
                }
            }
        }
    }

    /** Kode barang berikutnya: nomor LPT-#### terbesar + 1. */
    public function nextCode(): string
    {
        $max = Product::where('product_code', 'like', 'LPT-%')->pluck('product_code')
            ->map(fn (string $code) => preg_match('/^LPT-(\d+)$/', $code, $m) ? (int) $m[1] : 0)
            ->max() ?? 0;

        return 'LPT-'.str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
    }
}

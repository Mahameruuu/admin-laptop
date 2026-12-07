<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    /** Pilihan dropdown RAM di form barang. */
    public const RAM_OPTIONS = ['2 GB', '4 GB', '8 GB', '12 GB', '16 GB', '24 GB', '32 GB', '64 GB'];

    /** Pilihan dropdown storage di form barang. */
    public const STORAGE_OPTIONS = [
        '128 GB SSD', '256 GB SSD', '512 GB SSD', '1 TB SSD', '2 TB SSD',
        '500 GB HDD', '1 TB HDD',
        '128 GB SSD + 1 TB HDD', '256 GB SSD + 1 TB HDD', '512 GB SSD + 1 TB HDD',
    ];

    /** Saran processor umum (bukan daftar wajib: admin tetap boleh mengetik model lain). */
    public const PROCESSOR_SUGGESTIONS = [
        'Intel Celeron N4020', 'Intel Celeron N4500', 'Intel Pentium Silver N5030',
        'Intel Core i3-6006U', 'Intel Core i3-7020U', 'Intel Core i3-8145U', 'Intel Core i3-1005G1', 'Intel Core i3-1115G4', 'Intel Core i3-1215U',
        'Intel Core i5-6300U', 'Intel Core i5-7200U', 'Intel Core i5-8250U', 'Intel Core i5-8265U', 'Intel Core i5-8350U',
        'Intel Core i5-10210U', 'Intel Core i5-1135G7', 'Intel Core i5-1235U', 'Intel Core i5-12450H',
        'Intel Core i7-6600U', 'Intel Core i7-7500U', 'Intel Core i7-8550U', 'Intel Core i7-8650U',
        'Intel Core i7-10510U', 'Intel Core i7-1165G7', 'Intel Core i7-1255U', 'Intel Core i7-12700H',
        'AMD Ryzen 3 3250U', 'AMD Ryzen 3 5300U', 'AMD Ryzen 5 3500U', 'AMD Ryzen 5 4500U', 'AMD Ryzen 5 5500U',
        'AMD Ryzen 5 5600H', 'AMD Ryzen 7 4700U', 'AMD Ryzen 7 5700U', 'AMD Ryzen 7 5800H',
        'Apple M1', 'Apple M1 Pro', 'Apple M2', 'Apple M3',
    ];

    /** Saran processor untuk form: daftar umum + processor yang sudah pernah diinput. */
    public static function processorSuggestions(): array
    {
        return collect(self::PROCESSOR_SUGGESTIONS)
            ->merge(self::query()->distinct()->pluck('processor'))
            ->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
    }

    /**
     * Pilihan dropdown untuk kolom 'ram' / 'storage'. Nilai lama milik barang ini
     * yang tidak ada di daftar tetap disertakan, agar data lama tidak hilang saat edit.
     */
    public static function optionsFor(string $field, ?self $product = null): array
    {
        $options = match ($field) {
            'ram' => self::RAM_OPTIONS,
            'storage' => self::STORAGE_OPTIONS,
        };

        $current = $product?->getAttribute($field);
        if ($current !== null && $current !== '' && ! in_array($current, $options, true)) {
            $options[] = $current;
        }

        return $options;
    }

    /** Kolom yang boleh diisi dari form (mass assignment protection). */
    protected $fillable = [
        'product_code', 'name', 'brand', 'processor', 'ram', 'storage',
        'condition', 'purchase_price', 'selling_price', 'stock', 'description', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'integer',
            'selling_price' => 'integer',
            'stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** Produk aktif yang masih bisa dijual. */
    public function scopeSellable(Builder $q): Builder
    {
        return $q->active()->where('stock', '>', 0);
    }

    public function scopeLowStock(Builder $q): Builder
    {
        return $q->where('stock', '>', 0)->where('stock', '<=', config('store.low_stock_threshold'));
    }

    public function scopeOutOfStock(Builder $q): Builder
    {
        return $q->where('stock', 0);
    }

    /** Pencarian nama/kode. Karakter wildcard LIKE (% dan _) di-escape. */
    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('product_code', 'like', $like));
    }

    public function stockState(): string
    {
        if ($this->stock <= 0) {
            return 'habis';
        }

        return $this->stock <= config('store.low_stock_threshold') ? 'rendah' : 'tersedia';
    }

    public function hasTransactions(): bool
    {
        return $this->saleItems()->exists();
    }
}

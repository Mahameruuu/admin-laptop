<?php

namespace App\Http\Requests;

use App\Enums\ProductCondition;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi tambah & ubah barang (PRD 3.2). */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        // "Rp3.000.000" atau "3.000.000" -> 3000000
        $clean = fn ($v) => is_string($v) ? preg_replace('/[^\d-]/', '', $v) : $v;

        $this->merge([
            'purchase_price' => $clean($this->input('purchase_price')),
            'selling_price' => $clean($this->input('selling_price')),
            'is_active' => $this->boolean('is_active', true),
        ]);
    }

    public function rules(): array
    {
        // Kode barang dibuat otomatis (ProductService::create) dan tidak bisa diubah,
        // jadi tidak divalidasi di sini dan tidak pernah ikut validated().
        // RAM & storage wajib dari dropdown. Nilai lama di luar daftar tetap boleh saat edit.
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:150'],
            'brand' => ['required', 'string', 'max:50'],
            'processor' => ['required', 'string', 'max:100'],
            'ram' => ['required', 'string', Rule::in(Product::optionsFor('ram', $product))],
            'storage' => ['required', 'string', Rule::in(Product::optionsFor('storage', $product))],
            'condition' => ['required', Rule::in(ProductCondition::values())],
            'purchase_price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'selling_price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama laptop',
            'brand' => 'brand',
            'processor' => 'processor',
            'ram' => 'RAM',
            'storage' => 'storage',
            'condition' => 'kondisi',
            'purchase_price' => 'harga beli',
            'selling_price' => 'harga jual',
            'stock' => 'stok',
            'description' => 'deskripsi',
        ];
    }

    public function messages(): array
    {
        return [
            'ram.in' => 'Pilih RAM dari daftar yang tersedia.',
            'storage.in' => 'Pilih storage dari daftar yang tersedia.',
            'purchase_price.min' => 'Harga beli tidak boleh negatif.',
            'selling_price.min' => 'Harga jual tidak boleh negatif.',
            'stock.min' => 'Stok tidak boleh negatif.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi format input transaksi. Aturan stok & total dicek ulang
 * di SaleService dengan data terkunci dari database.
 */
class SaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $amount = $this->input('payment_amount');
        $items = collect($this->input('items', []))
            ->filter(fn ($row) => is_array($row) && ! empty($row['product_id']))
            ->values()->all();

        $type = $this->input('payment_type') ?: null;
        $unpaid = $type === PaymentType::Unpaid->value;

        $this->merge([
            'items' => $items,
            'payment_type' => $type,
            // Belum Bayar: metode & nominal diabaikan. Lunas: nominal dihitung server (= total).
            'payment_amount' => $unpaid || $type === PaymentType::Full->value ? null
                : (is_string($amount) ? preg_replace('/[^\d-]/', '', $amount) : $amount),
            'payment_method' => $unpaid ? null : ($this->input('payment_method') ?: null),
        ]);
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{6,20}$/'],
            'transaction_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:2000-01-01'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('is_active', true)],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'payment_type' => ['nullable', Rule::enum(PaymentType::class)],
            'payment_method' => ['nullable', 'required_if:payment_type,'.PaymentType::DownPayment->value.','.PaymentType::Full->value, Rule::enum(PaymentMethod::class)],
            'payment_amount' => ['nullable', 'integer', 'min:1', 'max:100000000000',
                Rule::requiredIf(fn () => $this->input('payment_type') === PaymentType::DownPayment->value
                    || ($this->input('payment_type') === null && $this->filled('payment_method')))],
            'payment_notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_name' => 'nama pelanggan',
            'customer_phone' => 'nomor telepon',
            'transaction_date' => 'tanggal transaksi',
            'items' => 'barang',
            'items.*.product_id' => 'barang',
            'items.*.quantity' => 'jumlah',
            'payment_type' => 'status pembayaran',
            'payment_method' => 'metode pembayaran',
            'payment_amount' => 'nominal pembayaran',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Transaksi minimal memiliki satu barang.',
            'items.min' => 'Transaksi minimal memiliki satu barang.',
            'items.*.quantity.min' => 'Jumlah barang harus lebih dari nol.',
            'items.*.product_id.exists' => 'Barang yang dipilih tidak tersedia.',
            'customer_phone.regex' => 'Nomor telepon hanya boleh angka, spasi, + dan -.',
            'transaction_date.before_or_equal' => 'Tanggal transaksi tidak boleh di masa depan.',
            'payment_amount.min' => 'Nominal pembayaran harus lebih dari nol.',
            'payment_amount.required' => 'Isi nominal DP yang dibayar.',
            'payment_method.required_if' => 'Pilih metode pembayaran.',
        ];
    }
}

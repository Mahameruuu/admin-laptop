<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $amount = $this->input('amount');
        $this->merge(['amount' => is_string($amount) ? preg_replace('/[^\d-]/', '', $amount) : $amount]);
    }

    public function rules(): array
    {
        return [
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'amount' => ['required', 'integer', 'min:1', 'max:100000000000'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['payment_method' => 'metode pembayaran', 'amount' => 'nominal pembayaran', 'notes' => 'keterangan'];
    }

    public function messages(): array
    {
        return ['amount.min' => 'Nominal pembayaran harus lebih dari nol.'];
    }
}

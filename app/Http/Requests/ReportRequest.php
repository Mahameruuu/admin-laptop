<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Enums\SalePaymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Filter laporan: semua opsional, nilai di luar daftar ditolak. */
class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'payment_status' => ['nullable', Rule::enum(SalePaymentStatus::class)],
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
        ];
    }

    public function attributes(): array
    {
        return ['date_from' => 'tanggal awal', 'date_to' => 'tanggal akhir'];
    }

    public function filters(): array
    {
        return [
            'date_from' => $this->validated('date_from'),
            'date_to' => $this->validated('date_to'),
            'payment_status' => $this->validated('payment_status'),
            'payment_method' => $this->validated('payment_method'),
        ];
    }
}

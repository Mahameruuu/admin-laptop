<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    /** Status & konfirmasi hanya diubah lewat PaymentService. */
    protected $fillable = ['payment_date', 'amount', 'payment_method', 'reference_number', 'notes'];

    protected function casts(): array
    {
        return [
            'payment_date' => 'datetime',
            'confirmed_at' => 'datetime',
            'amount' => 'integer',
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function isPending(): bool
    {
        return $this->payment_status === PaymentStatus::Pending;
    }

    /** Batas waktu VA (hanya tampilan simulasi). */
    public function vaDeadline()
    {
        return $this->created_at?->copy()->addHours(config('store.simulation.va_valid_hours'));
    }
}

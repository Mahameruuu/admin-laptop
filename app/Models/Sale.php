<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\SalePaymentStatus;
use App\Enums\TransactionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    /**
     * Status dan total TIDAK ada di $fillable: hanya boleh diubah oleh
     * SaleService / PaymentService, bukan dari input form.
     */
    protected $fillable = ['customer_id', 'transaction_date'];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'datetime',
            'cancelled_at' => 'datetime',
            'total_amount' => 'integer',
            'transaction_status' => TransactionStatus::class,
            'payment_status' => SalePaymentStatus::class,
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('id');
    }

    /** Transaksi valid = tidak dibatalkan (PRD: dibatalkan tidak dihitung). */
    public function scopeValid(Builder $q): Builder
    {
        return $q->where('transaction_status', TransactionStatus::Completed->value);
    }

    /** Menambahkan kolom paid_amount = SUM(pembayaran CONFIRMED). */
    public function scopeWithPaidAmount(Builder $q): Builder
    {
        return $q->withSum(
            ['payments as paid_amount' => fn ($p) => $p->where('payment_status', PaymentStatus::Confirmed->value)],
            'amount'
        );
    }

    public function paidAmount(): int
    {
        if (array_key_exists('paid_amount', $this->attributes)) {
            return (int) $this->attributes['paid_amount'];
        }

        return (int) $this->payments()->where('payment_status', PaymentStatus::Confirmed->value)->sum('amount');
    }

    public function pendingAmount(): int
    {
        return (int) $this->payments()->where('payment_status', PaymentStatus::Pending->value)->sum('amount');
    }

    public function remainingAmount(): int
    {
        return max(0, $this->total_amount - $this->paidAmount());
    }

    public function isCancelled(): bool
    {
        return $this->transaction_status === TransactionStatus::Cancelled;
    }

    public function customerName(): string
    {
        return $this->customer?->name ?? 'Umum';
    }
}

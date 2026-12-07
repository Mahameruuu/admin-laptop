<?php

namespace App\Enums;

/** Status satu record pembayaran. */
enum PaymentStatus: string
{
    case Pending = 'PENDING';
    case Confirmed = 'CONFIRMED';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Confirmed => 'Confirmed',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'badge-warning',
            self::Confirmed => 'badge-success',
        };
    }
}

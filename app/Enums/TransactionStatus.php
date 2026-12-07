<?php

namespace App\Enums;

/** Status transaksi, terpisah dari status pembayaran. */
enum TransactionStatus: string
{
    case Completed = 'SELESAI';
    case Cancelled = 'DIBATALKAN';

    public function label(): string
    {
        return match ($this) {
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Completed => 'badge-primary',
            self::Cancelled => 'badge-muted',
        };
    }

    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $c) {
            $out[$c->value] = $c->label();
        }

        return $out;
    }
}

<?php

namespace App\Enums;

/** Status pembayaran sebuah transaksi (dihitung dari pembayaran CONFIRMED). */
enum SalePaymentStatus: string
{
    case Unpaid = 'BELUM_LUNAS';
    case DownPayment = 'DP';
    case Paid = 'LUNAS';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum Lunas',
            self::DownPayment => 'DP',
            self::Paid => 'Lunas',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Unpaid => 'badge-error',
            self::DownPayment => 'badge-warning',
            self::Paid => 'badge-success',
        };
    }

    /**
     * Rumus PRD 3.5.E:
     * dibayar = 0 -> Belum Lunas, 0 < dibayar < total -> DP, dibayar = total -> Lunas.
     */
    public static function fromAmounts(int $total, int $paid): self
    {
        if ($paid <= 0) {
            return self::Unpaid;
        }

        return $paid >= $total ? self::Paid : self::DownPayment;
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

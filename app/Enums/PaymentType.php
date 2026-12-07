<?php

namespace App\Enums;

/**
 * Status pembayaran yang dipilih admin saat membuat transaksi:
 * Lunas = bayar penuh sebesar total, DP = bayar sebagian, Belum Bayar = tanpa pembayaran.
 * (Status akhir transaksi tetap dihitung dari pembayaran CONFIRMED, lihat SalePaymentStatus.)
 */
enum PaymentType: string
{
    case Full = 'LUNAS';
    case DownPayment = 'DP';
    case Unpaid = 'BELUM_BAYAR';

    public function label(): string
    {
        return match ($this) {
            self::Full => 'Lunas',
            self::DownPayment => 'DP (uang muka)',
            self::Unpaid => 'Belum Bayar',
        };
    }
}

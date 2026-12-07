<?php

namespace App\Support;

/** Format rupiah tanpa ekstensi intl (XAMPP tidak selalu menyertakannya). */
class Rupiah
{
    public static function format(int|float|null $amount): string
    {
        return 'Rp'.number_format((int) $amount, 0, ',', '.');
    }
}

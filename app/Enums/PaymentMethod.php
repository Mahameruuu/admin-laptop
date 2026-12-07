<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'CASH';
    case VirtualAccount = 'VA';
    case Qris = 'QRIS';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash / Tunai',
            self::VirtualAccount => 'Virtual Account',
            self::Qris => 'QRIS',
        };
    }

    /** VA dan QRIS hanya simulasi: perlu konfirmasi manual oleh admin. */
    public function isSimulation(): bool
    {
        return $this !== self::Cash;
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

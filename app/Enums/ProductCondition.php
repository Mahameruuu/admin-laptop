<?php

namespace App\Enums;

enum ProductCondition: string
{
    case LikeNew = 'Like New';
    case Used = 'Bekas';
    case Minus = 'Minus';

    public static function values(): array
    {
        return array_map(fn ($c) => $c->value, self::cases());
    }
}

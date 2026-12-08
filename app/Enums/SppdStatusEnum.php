<?php

namespace App\Enums;

use App\Concerns\EnumTrait;
use BenSampo\Enum\Enum;

final class SppdStatusEnum extends Enum
{
    use EnumTrait;

    const DINAS = 'dinas';

    const LPJ = 'lpj';

    const VERIFIED = 'verified';

    const PAID = 'paid';

    public static function getDescription(mixed $value): string
    {
        return match ($value) {
            self::DINAS => 'Perjalanan Dinas',
            self::LPJ => 'LPJ Diserahkan',
            self::VERIFIED => 'Terverifikasi Finance',
            self::PAID => 'Sudah Dibayar',
            default => parent::getDescription($value),
        };
    }
}

<?php

namespace App\Enums;

use App\Concerns\EnumTrait;
use BenSampo\Enum\Enum;

final class KaryawanStatusEnum extends Enum
{
    use EnumTrait;

    const TETAP = 'tetap';

    const KONTRAK = 'kontrak';

    const HARIAN = 'harian';

    const MAGANG = 'magang';

    public static function getDescription(mixed $value): string
    {
        return match ($value) {
            self::TETAP => 'Tetap',
            self::KONTRAK => 'Kontrak (PKWT)',
            self::HARIAN => 'Harian Lepas',
            self::MAGANG => 'Magang',
            default => parent::getDescription($value),
        };
    }
}

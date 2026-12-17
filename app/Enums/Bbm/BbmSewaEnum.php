<?php

namespace App\Enums\Bbm;

use App\Concerns\EnumTrait;
use BenSampo\Enum\Enum;

final class BbmSewaEnum extends Enum
{
    use EnumTrait;

    const SEWA = 'Sewa';

    const COP = 'COP';

    public static function getDescription(mixed $value): string
    {
        return match ($value) {
            self::SEWA => 'Sewa',
            self::COP => 'COP',
            default => parent::getDescription($value),
        };
    }
}

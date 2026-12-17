<?php

namespace App\Enums\Bbm;

use App\Concerns\EnumTrait;
use BenSampo\Enum\Enum;

final class BbmVerifikasiStatusEnum extends Enum
{
    use EnumTrait;

    const MENUNGGU = 'menunggu';

    const DIVERIFIKASI = 'diverifikasi';

    const DITOLAK = 'ditolak';

    public static function getDescription(mixed $value): string
    {
        return match ($value) {
            self::MENUNGGU => 'Menunggu Verifikasi',
            self::DIVERIFIKASI => 'Diverifikasi',
            self::DITOLAK => 'Ditolak',
            default => parent::getDescription($value),
        };
    }
}

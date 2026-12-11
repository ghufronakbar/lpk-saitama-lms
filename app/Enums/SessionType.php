<?php

namespace App\Enums;

enum SessionType: string
{
    use HasLabels;

    case Bahasa = 'bahasa';
    case Kaiwa = 'kaiwa';
    case FmdMatematika = 'fmd_matematika';
    case FmdFisik = 'fmd_fisik';
    case FmdWawancara = 'fmd_wawancara';
    case Jisshujikan = 'jisshujikan';
    case Tryout = 'tryout';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Bahasa => 'Kelas bahasa',
            self::Kaiwa => 'Kaiwa (percakapan)',
            self::FmdMatematika => 'FMD: simulasi matematika',
            self::FmdFisik => 'FMD: latihan fisik',
            self::FmdWawancara => 'FMD: wawancara tiruan',
            self::Jisshujikan => 'Jisshujikan (belajar mandiri)',
            self::Tryout => 'Tryout',
            self::Lainnya => 'Lainnya',
        };
    }
}

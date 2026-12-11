<?php

namespace App\Enums;

enum SelectionStage: string
{
    use HasLabels;

    case Administrasi = 'administrasi';
    case Matematika = 'matematika';
    case PemeriksaanFisik = 'pemeriksaan_fisik';
    case KetahananFisik = 'ketahanan_fisik';
    case Wawancara = 'wawancara';
    case Mcu = 'mcu';
    case BahasaJepang = 'bahasa_jepang';
    case Paspor = 'paspor';

    public function label(): string
    {
        return match ($this) {
            self::Administrasi => 'Administrasi',
            self::Matematika => 'Matematika dasar',
            self::PemeriksaanFisik => 'Pemeriksaan fisik',
            self::KetahananFisik => 'Ketahanan fisik',
            self::Wawancara => 'Wawancara IM Japan',
            self::Mcu => 'MCU',
            self::BahasaJepang => 'Tes bahasa Jepang',
            self::Paspor => 'Paspor',
        };
    }
}

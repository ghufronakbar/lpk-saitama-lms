<?php

namespace App\Enums;

enum LifecycleStatus: string
{
    use HasLabels;

    case Aktif = 'aktif';
    case Direkomendasikan = 'direkomendasikan';
    case Seleksi = 'seleksi';
    case LolosSeleksi = 'lolos_seleksi';
    case PelatihanPemerintah = 'pelatihan_pemerintah';
    case Berangkat = 'berangkat';
    case DiJepang = 'di_jepang';
    case Alumni = 'alumni';
    case Berhenti = 'berhenti';

    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif belajar',
            self::Direkomendasikan => 'Direkomendasikan',
            self::Seleksi => 'Mengikuti seleksi',
            self::LolosSeleksi => 'Lolos seleksi',
            self::PelatihanPemerintah => 'Pelatihan pemerintah',
            self::Berangkat => 'Berangkat',
            self::DiJepang => 'Di Jepang',
            self::Alumni => 'Alumni',
            self::Berhenti => 'Berhenti',
        };
    }
}

<?php

namespace App\Enums;

enum MilestoneType: string
{
    use HasLabels;

    case PendalamanMateri = 'pendalaman_materi';
    case Tahap1 = 'tahap_1';
    case Tahap2 = 'tahap_2';
    case CoeTerbit = 'coe_terbit';
    case Berangkat = 'berangkat';
    case TibaDiJepang = 'tiba_di_jepang';
    case PindahPerusahaan = 'pindah_perusahaan';
    case SelesaiKontrak = 'selesai_kontrak';
    case Pulang = 'pulang';
    case Wirausaha = 'wirausaha';

    public function label(): string
    {
        return match ($this) {
            self::PendalamanMateri => 'Pendalaman materi',
            self::Tahap1 => 'Pelatihan Tahap I',
            self::Tahap2 => 'Pelatihan Tahap II',
            self::CoeTerbit => 'CoE terbit',
            self::Berangkat => 'Berangkat ke Jepang',
            self::TibaDiJepang => 'Tiba di Jepang',
            self::PindahPerusahaan => 'Pindah perusahaan',
            self::SelesaiKontrak => 'Selesai kontrak',
            self::Pulang => 'Pulang ke Indonesia',
            self::Wirausaha => 'Memulai wirausaha',
        };
    }
}

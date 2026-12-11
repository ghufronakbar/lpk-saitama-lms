<?php

namespace App\Enums;

enum UserRole: string
{
    use HasLabels;

    case Pimpinan = 'pimpinan';
    case Admin = 'admin';
    case Guru = 'guru';
    case PembimbingAsrama = 'pembimbing_asrama';
    case Siswa = 'siswa';

    public function label(): string
    {
        return match ($this) {
            self::Pimpinan => 'Pimpinan',
            self::Admin => 'Admin Akademik',
            self::Guru => 'Guru',
            self::PembimbingAsrama => 'Pembimbing Asrama',
            self::Siswa => 'Siswa',
        };
    }
}

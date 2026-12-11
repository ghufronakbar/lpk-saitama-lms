<?php

namespace App\Enums;

enum DocumentType: string
{
    use HasLabels;

    case Ktp = 'ktp';
    case Kk = 'kk';
    case AktaLahir = 'akta_lahir';
    case Ijazah = 'ijazah';
    case Ak1 = 'ak1';
    case AkunSiapkerja = 'akun_siapkerja';
    case IzinOrangTua = 'izin_orang_tua';
    case SuratPernyataan = 'surat_pernyataan';
    case PasFoto = 'pas_foto';
    case Skck = 'skck';
    case Paspor = 'paspor';

    public function label(): string
    {
        return match ($this) {
            self::Ktp => 'KTP',
            self::Kk => 'Kartu Keluarga',
            self::AktaLahir => 'Akta lahir',
            self::Ijazah => 'Ijazah',
            self::Ak1 => 'Kartu Kuning (AK1)',
            self::AkunSiapkerja => 'Akun SIAPkerja',
            self::IzinOrangTua => 'Izin orang tua/wali',
            self::SuratPernyataan => 'Surat pernyataan',
            self::PasFoto => 'Pas foto',
            self::Skck => 'SKCK',
            self::Paspor => 'Paspor',
        };
    }
}

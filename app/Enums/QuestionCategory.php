<?php

namespace App\Enums;

enum QuestionCategory: string
{
    use HasLabels;

    case Kana = 'kana';
    case Kosakata = 'kosakata';
    case TataBahasa = 'tata_bahasa';
    case Membaca = 'membaca';
    case Menyimak = 'menyimak';
    case Ungkapan = 'ungkapan';
    case Matematika = 'matematika';
    case PengetahuanProgram = 'pengetahuan_program';

    public function label(): string
    {
        return match ($this) {
            self::Kana => 'Huruf kana',
            self::Kosakata => 'Kosakata',
            self::TataBahasa => 'Tata bahasa',
            self::Membaca => 'Membaca',
            self::Menyimak => 'Menyimak',
            self::Ungkapan => 'Percakapan & ungkapan',
            self::Matematika => 'Matematika',
            self::PengetahuanProgram => 'Pengetahuan program',
        };
    }
}

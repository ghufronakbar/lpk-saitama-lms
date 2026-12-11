<?php

namespace App\Enums;

enum ExamKind: string
{
    use HasLabels;

    case KuisBab = 'kuis_bab';
    case TryoutImJapan = 'tryout_imjapan';
    case SimulasiMatematika = 'simulasi_matematika';
    case JftBasic = 'jft_basic';
    case JlptN5 = 'jlpt_n5';
    case JlptN4 = 'jlpt_n4';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::KuisBab => 'Kuis bab',
            self::TryoutImJapan => 'Tryout bahasa IM Japan',
            self::SimulasiMatematika => 'Simulasi matematika',
            self::JftBasic => 'Simulasi JFT-Basic',
            self::JlptN5 => 'Simulasi JLPT N5',
            self::JlptN4 => 'Simulasi JLPT N4',
            self::Lainnya => 'Lainnya',
        };
    }
}

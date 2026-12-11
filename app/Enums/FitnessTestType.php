<?php

namespace App\Enums;

enum FitnessTestType: string
{
    use HasLabels;

    case Lari2400 = 'lari_2400m';
    case Lari1500 = 'lari_1500m';
    case PushUp = 'push_up';
    case SitUp = 'sit_up';
    case TinggiBadan = 'tinggi_badan';
    case BeratBadan = 'berat_badan';

    public function label(): string
    {
        return match ($this) {
            self::Lari2400 => 'Lari 2,4 km',
            self::Lari1500 => 'Lari 1,5 km',
            self::PushUp => 'Push-up',
            self::SitUp => 'Sit-up',
            self::TinggiBadan => 'Tinggi badan',
            self::BeratBadan => 'Berat badan',
        };
    }
}

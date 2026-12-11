<?php

namespace App\Support\Exams;

use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Generates original math test sheets that follow the layout of the LPK's
 * sample sheet (K-014): 50 short-answer questions in 30 minutes, the same
 * topic in the same position (1–15 arithmetic, 16–25 unit conversion, ...).
 *
 * Every packet uses different numbers (deterministic per seed) and every
 * answer is computed here with integer arithmetic, never typed by hand.
 * Numbers in prompts are written without thousands separators, like the
 * sample; answer keys use the Indonesian format ("6.016,2").
 */
final class MathSheetGenerator
{
    /** Topic of each block of question numbers, in sheet order. */
    public const TOPICS = [
        'operasi_hitung' => ['label' => 'Operasi hitung', 'from' => 1, 'to' => 15],
        'konversi_satuan' => ['label' => 'Konversi satuan', 'from' => 16, 'to' => 25],
        'akar' => ['label' => 'Akar & kuadrat', 'from' => 26, 'to' => 27],
        'desimal' => ['label' => 'Bilangan desimal', 'from' => 28, 'to' => 31],
        'pecahan' => ['label' => 'Pecahan', 'from' => 32, 'to' => 36],
        'deret_statistik' => ['label' => 'Deret, rata-rata & toleransi', 'from' => 37, 'to' => 42],
        'perbandingan_persen' => ['label' => 'Perbandingan & persen', 'from' => 43, 'to' => 44],
        'geometri' => ['label' => 'Geometri', 'from' => 45, 'to' => 50],
    ];

    private Randomizer $random;

    public function __construct(int $seed)
    {
        $this->random = new Randomizer(new Mt19937($seed));
    }

    /**
     * @return list<array{nomor: int, topik: string, prompt: string, answer: string, accepted: list<string>, tolerance: ?float, unit: ?string, explanation: ?string}>
     */
    public function sheet(): array
    {
        $items = [
            // 1–15 operasi hitung
            $this->addDecimals(),
            $this->addIntegers(1000, 9999, 1000, 9999),
            $this->addIntegers(10000, 99999, 1000, 9999),
            $this->subtractPositive(),
            $this->subtractPositive(),
            $this->subtractNegative(),
            $this->multiply(),
            $this->divide(20, 99, 12, 39, 1000),
            $this->divide(11, 45, 11, 22, 100),
            $this->missingAddend(),
            $this->missingFactor(),
            $this->linearEquation(),
            $this->subtractThenAdd(),
            $this->divideThenAdd(),
            $this->addThenMultiply(),
            // 16–25 konversi satuan
            ...$this->conversions(),
            // 26–27 akar
            $this->squareRoot(),
            $this->squareUnderRoot(),
            // 28–31 desimal
            $this->decimalAdd(),
            $this->decimalSubtractNegative(),
            $this->decimalAddThousandths(),
            $this->decimalMultiply(),
            // 32–36 pecahan
            $this->simplifyFraction(),
            $this->addFractions(),
            $this->wholeTimesFraction(),
            $this->subtractMixed(),
            $this->decimalToHundredths(),
            // 37–42 deret, rata-rata, toleransi
            $this->arithmeticSequence(),
            $this->tenfoldSequence(),
            $this->mean(),
            ...$this->tolerance(),
            // 43–44 perbandingan & persen
            $this->compare(),
            $this->percent(),
            // 45–50 geometri
            $this->rightTriangleAngle(),
            $this->rectanglePerimeter(),
            $this->triangleArea(),
            $this->circleArea(),
            $this->boxVolume(),
            $this->circleCircumference(),
        ];

        $numbered = [];

        foreach ($items as $index => $item) {
            $nomor = $index + 1;
            $numbered[] = ['nomor' => $nomor, 'topik' => self::topicOf($nomor), ...$item];
        }

        return $numbered;
    }

    public static function topicOf(int $nomor): string
    {
        foreach (self::TOPICS as $key => $topic) {
            if ($nomor >= $topic['from'] && $nomor <= $topic['to']) {
                return $key;
            }
        }

        return 'operasi_hitung';
    }

    // ---- 1–15 -------------------------------------------------------------

    private function addDecimals(): array
    {
        $a = $this->int(10001, 49999);
        $b = $this->int(10001, 49999);

        return $this->numeric(self::dec($a, 1, false).' + '.self::dec($b, 1, false), self::dec($a + $b, 1));
    }

    private function addIntegers(int $minA, int $maxA, int $minB, int $maxB): array
    {
        $a = $this->int($minA, $maxA);
        $b = $this->int($minB, $maxB);

        return $this->numeric("{$a} + {$b}", self::dec($a + $b, 0));
    }

    private function subtractPositive(): array
    {
        $a = $this->int(500, 999);
        $b = $this->int(101, $a - 50);

        return $this->numeric("{$a} − {$b}", self::dec($a - $b, 0));
    }

    private function subtractNegative(): array
    {
        $a = $this->int(1000, 8800);
        $b = $this->int($a + 100, 9999);

        return $this->numeric("{$a} − {$b}", self::dec($a - $b, 0), 'Bilangan kecil dikurangi bilangan besar hasilnya negatif.');
    }

    private function multiply(): array
    {
        $a = $this->int(12, 99);
        $b = $this->int(12, 99);

        return $this->numeric("{$a} × {$b}", self::dec($a * $b, 0));
    }

    private function divide(int $minQ, int $maxQ, int $minD, int $maxD, int $minDividend): array
    {
        do {
            $quotient = $this->int($minQ, $maxQ);
            $divisor = $this->int($minD, $maxD);
        } while ($quotient * $divisor < $minDividend || $quotient * $divisor > $minDividend * 10 - 1);

        $dividend = $quotient * $divisor;

        return $this->numeric("{$dividend} ÷ {$divisor}", self::dec($quotient, 0));
    }

    private function missingAddend(): array
    {
        $x = $this->int(20, 99);
        $a = $this->int(20, 99);

        return $this->numeric('( ? ) + '.$a.' = '.($x + $a), (string) $x);
    }

    private function missingFactor(): array
    {
        $x = $this->int(11, 49);
        $a = $this->int(11, 29);

        return $this->numeric('( ? ) × '.$a.' = '.($x * $a), (string) $x);
    }

    private function linearEquation(): array
    {
        $x = $this->int(8, 25);
        $a = $this->int(3, 9);
        $b = $this->int(2, 15);

        return $this->numeric("{$a}x − {$b} = ".($a * $x - $b).'. Berapa x?', (string) $x, "{$a}x = ".($a * $x).", jadi x = {$x}.");
    }

    private function subtractThenAdd(): array
    {
        $a = $this->int(30, 99);
        $b = $this->int(10, $a);
        $c = $this->int(50, 199);

        return $this->numeric("{$a} − {$b} + {$c}", self::dec($a - $b + $c, 0), 'Tambah dan kurang dikerjakan dari kiri.');
    }

    private function divideThenAdd(): array
    {
        $b = $this->int(3, 9);
        $q = $this->int(20, 90);
        $c = $this->int(10, 40);
        $a = $b * $q;

        return $this->numeric("{$a} ÷ {$b} + {$c}", self::dec($q + $c, 0), 'Bagi dulu, baru tambah.');
    }

    private function addThenMultiply(): array
    {
        $a = $this->int(10, 60);
        $b = $this->int(2, 9);
        $c = $this->int(11, 40);

        return $this->numeric("{$a} + {$b} × {$c}", self::dec($a + $b * $c, 0), 'Kali dulu, baru tambah.');
    }

    // ---- 16–25 ------------------------------------------------------------

    /**
     * @return list<array<string, mixed>>
     */
    private function conversions(): array
    {
        $cm = $this->int(11, 99);
        $m10 = $this->int(11, 99);
        $km10 = $this->int(11, 99);
        $g100 = $this->int(101, 999);
        $t10 = $this->int(11, 99);
        $cc = $this->int(101, 999);
        $l10 = $this->int(11, 199);
        $min10 = $this->int(11, 199);
        $hour10 = $this->int(11, 99);
        $hours = $this->int(50, 200);

        return [
            $this->numeric("{$cm} cm = … m", self::dec($cm, 2), '1 m = 100 cm.', 'm'),
            $this->numeric(self::dec($m10, 1).' m = … mm', self::dec($m10 * 100, 0), '1 m = 1.000 mm.', 'mm'),
            $this->numeric(self::dec($km10, 1).' km = … m', self::dec($km10 * 100, 0), '1 km = 1.000 m.', 'm'),
            $this->numeric(($g100 * 100).' g = … kg', self::dec($g100, 1), '1 kg = 1.000 g.', 'kg'),
            $this->numeric(self::dec($t10, 1).' t = … kg', self::dec($t10 * 100, 0), '1 ton = 1.000 kg.', 'kg'),
            $this->numeric("{$cc} cc = … ml", self::dec($cc, 0), '1 cc = 1 ml.', 'ml'),
            $this->numeric(self::dec($l10, 1).' liter = … cc', self::dec($l10 * 100, 0), '1 liter = 1.000 cc.', 'cc'),
            $this->numeric(self::dec($min10, 1).' menit = … detik', self::dec($min10 * 6, 0), '1 menit = 60 detik.', 'detik'),
            $this->numeric(self::dec($hour10, 1).' jam = … menit', self::dec($hour10 * 6, 0), '1 jam = 60 menit.', 'menit'),
            $this->numeric(($hours * 60).' menit = … jam', self::dec($hours, 0), '1 jam = 60 menit.', 'jam'),
        ];
    }

    // ---- 26–31 ------------------------------------------------------------

    private function squareRoot(): array
    {
        $r = $this->int(31, 99);

        return $this->numeric('√'.($r * $r), (string) $r, "{$r} × {$r} = ".self::dec($r * $r, 0).'.');
    }

    private function squareUnderRoot(): array
    {
        $r = $this->int(31, 99);

        return $this->numeric("{$r} = √( ? )", self::dec($r * $r, 0), "{$r} × {$r}.");
    }

    private function decimalAdd(): array
    {
        $a = $this->int(101, 999);
        $b = $this->int(11, 99);

        return $this->numeric(self::dec($a, 2, false).' + '.self::dec($b, 2, false), self::dec($a + $b, 2));
    }

    private function decimalSubtractNegative(): array
    {
        $a = $this->int(11, 99);
        $b10 = $this->int(21, 99);

        return $this->numeric(self::dec($a, 2, false).' − '.self::dec($b10, 1, false), self::dec($a - $b10 * 10, 2));
    }

    private function decimalAddThousandths(): array
    {
        $a = $this->int(101, 999);
        $b = $this->int(11, 99);

        return $this->numeric(self::dec($a, 2, false).' + '.self::dec($b, 3, false), self::dec($a * 10 + $b, 3), 'Samakan jumlah angka di belakang koma.');
    }

    private function decimalMultiply(): array
    {
        $a = $this->int(11, 99);
        $b = $this->int(11, 99);

        return $this->numeric(self::dec($a, 1, false).' × '.self::dec($b, 1, false), self::dec($a * $b, 2));
    }

    // ---- 32–36 ------------------------------------------------------------

    private function simplifyFraction(): array
    {
        do {
            $n = $this->int(1, 9);
            $d = $this->int($n + 1, 13);
        } while (self::gcd($n, $d) !== 1);

        $k = $this->int(7, 19);

        return $this->text('Sederhanakan: '.($n * $k).'/'.($d * $k), "{$n}/{$d}", [], "Pembilang dan penyebut dibagi {$k}.");
    }

    private function addFractions(): array
    {
        $q1 = [2, 4, 8][$this->int(0, 2)];
        $q2 = $q1 * $this->int(2, 4);
        $a = $this->int(1, $q1 - 1);
        $b = $this->int(1, $q2 - 1);

        [$num, $den] = self::simplify($a * $q2 + $b * $q1, $q1 * $q2);

        return $this->text("{$a}/{$q1} + {$b}/{$q2}", self::mixed($num, $den), self::fractionForms($num, $den), 'Samakan penyebut, jumlahkan, lalu sederhanakan.');
    }

    private function wholeTimesFraction(): array
    {
        $w = $this->int(3, 12);
        $x = $this->int(2, 9);
        $result = $this->int(1, 4);

        return $this->numeric("{$w} × ".($x * $result).'/'.($w * $x), (string) $result);
    }

    private function subtractMixed(): array
    {
        $d2 = $this->int(2, 5);
        $d1 = $d2 * 2;
        $w1 = $this->int(4, 9);
        $w2 = $this->int(1, $w1 - 1);
        $n1 = $this->int(1, $d1 - 1);
        $n2 = $this->int(1, $d2 - 1);

        [$num, $den] = self::simplify(($w1 * $d1 + $n1) * $d2 - ($w2 * $d2 + $n2) * $d1, $d1 * $d2);

        return $this->text("{$w1} {$n1}/{$d1} − {$w2} {$n2}/{$d2}", self::mixed($num, $den), self::fractionForms($num, $den), 'Ubah ke pecahan biasa, samakan penyebut, kurangkan, lalu sederhanakan.');
    }

    private function decimalToHundredths(): array
    {
        do {
            $v = $this->int(11, 99);
        } while ($v % 10 === 0);

        [$num, $den] = self::simplify($v, 100);

        return $this->text('Tulis '.self::dec($v, 2, false).' sebagai pecahan berpenyebut 100', "{$v}/100", $den !== 100 ? ["{$num}/{$den}"] : []);
    }

    // ---- 37–42 ------------------------------------------------------------

    private function arithmeticSequence(): array
    {
        $a = $this->int(2, 20);
        $d = $this->int(3, 12);
        $terms = array_map(fn (int $i) => '('.($a + $i * $d).')', range(0, 4));
        $terms[3] = '( … )';

        return $this->numeric(implode(', ', $terms), (string) ($a + 3 * $d), "Selisih tetap {$d}.");
    }

    private function tenfoldSequence(): array
    {
        $x = $this->int(1, 9);

        return $this->numeric(
            '('.self::dec($x, 3, false).'), ( … ), ('.self::dec($x, 1, false).'), ('.$x.')',
            self::dec($x, 2),
            'Setiap suku dikali 10.',
        );
    }

    private function mean(): array
    {
        $values = [$this->int(40, 99), $this->int(40, 99), $this->int(40, 99)];
        $sum = array_sum($values);
        $answer = self::dec(intdiv($sum * 100 + 1, 3), 2); // rounded to 2 places (x,xx5 never occurs for /3)

        return $this->numeric('Rata-rata dari ('.implode(', ', $values).')', $answer, "({$sum}) ÷ 3, dibulatkan 2 angka di belakang koma.", null, 0.005);
    }

    /**
     * Questions 40–42 share one stem, like the sample sheet.
     *
     * @return list<array<string, mixed>>
     */
    private function tolerance(): array
    {
        $base = $this->int(20, 99);
        $up = $this->int(5, 95);     // hundredths
        $down = $this->int(1, 9);    // tenths
        $max = $base * 1000 + $up * 10;
        $min = $base * 1000 - $down * 100;
        $stem = "Ukuran standar {$base} dengan batas atas +".self::dec($up, 2, false).' dan batas bawah −'.self::dec($down, 1, false).'.';

        return [
            $this->numeric("{$stem} Berapa nilai maksimum?", self::dec($max, 3), 'Standar + batas atas.'),
            $this->numeric("{$stem} Berapa nilai tengah?", self::dec(intdiv($max + $min, 2), 3), '(Maksimum + minimum) ÷ 2.'),
            $this->numeric("{$stem} Berapa nilai minimum?", self::dec($min, 3), 'Standar − batas bawah.'),
        ];
    }

    // ---- 43–44 ------------------------------------------------------------

    private function compare(): array
    {
        do {
            $a = $this->int(1, 9);    // tenths
            $b = $this->int(10, 99);  // hundredths
        } while ($a * 10 === $b);

        $symbol = $a * 10 > $b ? '>' : '<';

        return $this->text(
            'Isi dengan tanda > atau <. Contoh: 5 ( > ) 2. Soal: '.self::dec($a, 1, false).' ( ? ) '.self::dec($b, 2, false),
            $symbol,
            [],
            'Bandingkan nilainya, bukan banyaknya angka.',
        );
    }

    private function percent(): array
    {
        $whole = $this->int(30, 99);
        $part = $this->int(5, $whole - 1);
        $tenths = intdiv($part * 2000 + $whole, $whole * 2); // round half up to 1 decimal

        return $this->numeric("{$part} buah dari {$whole} buah, berapa persen?", self::dec($tenths, 1), "{$part} ÷ {$whole} × 100%, dibulatkan 1 angka di belakang koma.", '%', 0.05);
    }

    // ---- 45–50 ------------------------------------------------------------

    private function rightTriangleAngle(): array
    {
        $angle = $this->int(201, 699);

        return $this->numeric(
            'Segitiga siku-siku memiliki sudut lancip '.self::dec($angle, 1, false).'°. Berapa derajat sudut lancip yang lain?',
            self::dec(900 - $angle, 1),
            'Jumlah sudut segitiga 180°, sudut siku-siku 90°.',
            '°',
        );
    }

    private function rectanglePerimeter(): array
    {
        $length = $this->int(30, 99);
        $width = $this->int(20, $length - 1);

        return $this->numeric(
            "Persegi panjang dengan panjang {$length} cm dan lebar {$width} cm. Berapa kelilingnya dalam dm?",
            self::dec(2 * ($length + $width), 1),
            '2 × (p + l) = '.(2 * ($length + $width)).' cm; 1 dm = 10 cm.',
            'dm',
        );
    }

    private function triangleArea(): array
    {
        $base = $this->int(10, 49) * 2;
        $height = $this->int(20, 99);
        $area = intdiv($base * $height, 2);

        return $this->numeric(
            "Segitiga dengan alas {$base} cm dan tinggi {$height} cm. Berapa luasnya dalam m²?",
            self::dec($area, 4),
            "½ × alas × tinggi = {$area} cm²; 1 m² = 10.000 cm².",
            'm²',
        );
    }

    private function circleArea(): array
    {
        $radius = 7 * $this->int(1, 4);

        return $this->numeric(
            "Lingkaran dengan jari-jari {$radius} cm. Berapa luasnya? (π = 22/7)",
            self::dec(intdiv(22 * $radius * $radius, 7), 0),
            '22/7 × r × r.',
            'cm²',
        );
    }

    private function boxVolume(): array
    {
        $length = $this->int(10, 50);
        $width = $this->int(10, 30);
        $height = $this->int(10, 30);

        return $this->numeric(
            "Balok dengan panjang {$length} cm, lebar {$width} cm, dan tinggi {$height} cm. Berapa isinya?",
            self::dec($length * $width * $height, 0),
            'p × l × t.',
            'cm³',
        );
    }

    private function circleCircumference(): array
    {
        $diameter = 7 * $this->int(1, 6);
        $centimetres = intdiv(22 * $diameter, 7);

        return $this->numeric(
            "Lingkaran dengan diameter {$diameter} cm. Berapa kelilingnya dalam meter? (π = 22/7)",
            self::dec($centimetres, 2),
            "22/7 × d = {$centimetres} cm; 1 m = 100 cm.",
            'm',
        );
    }

    // ---- helpers ----------------------------------------------------------

    private function int(int $min, int $max): int
    {
        return $this->random->getInt($min, $max);
    }

    /**
     * @return array{prompt: string, answer: string, accepted: list<string>, tolerance: float, unit: ?string, explanation: ?string}
     */
    private function numeric(string $prompt, string $answer, ?string $explanation = null, ?string $unit = null, float $tolerance = 0.0): array
    {
        return ['prompt' => $prompt, 'answer' => $answer, 'accepted' => [], 'tolerance' => $tolerance, 'unit' => $unit, 'explanation' => $explanation];
    }

    /**
     * @param  list<string>  $accepted
     * @return array{prompt: string, answer: string, accepted: list<string>, tolerance: null, unit: null, explanation: ?string}
     */
    private function text(string $prompt, string $answer, array $accepted = [], ?string $explanation = null): array
    {
        return ['prompt' => $prompt, 'answer' => $answer, 'accepted' => $accepted, 'tolerance' => null, 'unit' => null, 'explanation' => $explanation];
    }

    /**
     * Formats an integer that is scaled by 10^$places, e.g. dec(60162, 1) = "6.016,2".
     * Trailing zeros after the comma are dropped ("0,40" → "0,4").
     */
    public static function dec(int $scaled, int $places, bool $thousands = true): string
    {
        $sign = $scaled < 0 ? '-' : '';
        $absolute = abs($scaled);
        $factor = 10 ** $places;
        $whole = intdiv($absolute, $factor);
        $fraction = $places > 0 ? rtrim(str_pad((string) ($absolute % $factor), $places, '0', STR_PAD_LEFT), '0') : '';
        $wholeText = $thousands ? number_format($whole, 0, '', '.') : (string) $whole;

        return $sign.$wholeText.($fraction !== '' ? ','.$fraction : '');
    }

    public static function gcd(int $a, int $b): int
    {
        return $b === 0 ? abs($a) : self::gcd($b, $a % $b);
    }

    /**
     * @return array{0: int, 1: int}
     */
    public static function simplify(int $numerator, int $denominator): array
    {
        $gcd = self::gcd($numerator, $denominator);

        return [intdiv($numerator, $gcd), intdiv($denominator, $gcd)];
    }

    /** 4/3 → "1 1/3", 3/4 → "3/4", 2/1 → "2". */
    public static function mixed(int $numerator, int $denominator): string
    {
        $whole = intdiv($numerator, $denominator);
        $rest = $numerator % $denominator;

        return match (true) {
            $rest === 0 => (string) $whole,
            $whole === 0 => "{$rest}/{$denominator}",
            default => "{$whole} {$rest}/{$denominator}",
        };
    }

    /**
     * Other accepted forms of a simplified fraction (improper form of a mixed number).
     *
     * @return list<string>
     */
    private static function fractionForms(int $numerator, int $denominator): array
    {
        return $numerator > $denominator && $numerator % $denominator !== 0 ? ["{$numerator}/{$denominator}"] : [];
    }
}

<?php

namespace Tests\Unit;

use App\Models\Question;
use App\Support\Exams\AnswerChecker;
use App\Support\Exams\MathSheetGenerator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MathSheetTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: float}>
     */
    public static function numbers(): array
    {
        return [
            'thousands and decimal' => ['6.016,2', 6016.2],
            'plain decimal comma' => ['6016,2', 6016.2],
            'decimal point' => ['6016.2', 6016.2],
            'thousands only' => ['12.320', 12320.0],
            'small decimal point' => ['0.135', 0.135],
            'negative' => ['−5,12', -5.12],
            'percent sign' => ['33,3%', 33.3],
            'unit suffix' => ['24,4 dm', 24.4],
        ];
    }

    #[DataProvider('numbers')]
    public function test_it_parses_indonesian_numbers(string $raw, float $expected): void
    {
        $this->assertEqualsWithDelta($expected, AnswerChecker::parseNumber($raw), 1e-9);
    }

    public function test_short_answers_are_checked_as_numbers_or_text(): void
    {
        $numeric = new Question(['type' => 'isian', 'answer_key' => '6.837', 'numeric_tolerance' => 0]);
        $this->assertTrue(AnswerChecker::matches($numeric, '6837'));
        $this->assertTrue(AnswerChecker::matches($numeric, '6.837'));
        $this->assertFalse(AnswerChecker::matches($numeric, '6836'));

        $percent = new Question(['type' => 'isian', 'answer_key' => '33,3', 'numeric_tolerance' => 0.05]);
        $this->assertTrue(AnswerChecker::matches($percent, '33,33'));
        $this->assertFalse(AnswerChecker::matches($percent, '33'));

        $fraction = new Question(['type' => 'isian', 'answer_key' => '1 1/3', 'accepted_answers' => ['4/3']]);
        $this->assertTrue(AnswerChecker::matches($fraction, ' 1  1/3 '));
        $this->assertTrue(AnswerChecker::matches($fraction, '4/3'));
        $this->assertFalse(AnswerChecker::matches($fraction, '1/3'));

        $choice = new Question(['type' => 'pilihan_ganda', 'answer_key' => 'B']);
        $this->assertTrue(AnswerChecker::matches($choice, 'b'));
    }

    public function test_formatting_helpers(): void
    {
        $this->assertSame('6.016,2', MathSheetGenerator::dec(60162, 1));
        $this->assertSame('0,4', MathSheetGenerator::dec(40, 2));
        $this->assertSame('-979', MathSheetGenerator::dec(-979, 0));
        $this->assertSame('0,2016', MathSheetGenerator::dec(2016, 4));
        $this->assertSame('1 1/3', MathSheetGenerator::mixed(4, 3));
        $this->assertSame('15/16', MathSheetGenerator::mixed(15, 16));
    }

    public function test_a_sheet_has_50_numbered_questions_in_topic_order(): void
    {
        $sheet = (new MathSheetGenerator(1))->sheet();

        $this->assertCount(50, $sheet);
        $this->assertSame(range(1, 50), array_column($sheet, 'nomor'));
        $this->assertSame('operasi_hitung', $sheet[0]['topik']);
        $this->assertSame('konversi_satuan', $sheet[15]['topik']);
        $this->assertSame('geometri', $sheet[49]['topik']);
    }

    public function test_every_answer_key_passes_its_own_check_across_many_packets(): void
    {
        foreach (range(1, 200) as $seed) {
            foreach ((new MathSheetGenerator($seed))->sheet() as $item) {
                $question = new Question([
                    'type' => 'isian',
                    'answer_key' => $item['answer'],
                    'accepted_answers' => $item['accepted'],
                    'numeric_tolerance' => $item['tolerance'],
                ]);

                $this->assertTrue(AnswerChecker::matches($question, $item['answer']), "seed {$seed} no {$item['nomor']}");

                if ($item['tolerance'] !== null) {
                    $this->assertNotNull(AnswerChecker::parseNumber($item['answer']), "seed {$seed} no {$item['nomor']}: {$item['answer']}");
                }
            }
        }
    }

    public function test_packets_are_deterministic_and_differ_from_each_other(): void
    {
        $this->assertSame((new MathSheetGenerator(7))->sheet(), (new MathSheetGenerator(7))->sheet());
        $this->assertNotSame(
            array_column((new MathSheetGenerator(7))->sheet(), 'prompt'),
            array_column((new MathSheetGenerator(8))->sheet(), 'prompt'),
        );
    }
}

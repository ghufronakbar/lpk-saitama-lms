<?php

namespace Tests\Unit;

use App\Support\Fmd\FitnessStandard;
use App\Support\Fmd\InterviewRubric;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Parsing what a teacher types into the fitness grid. Without a rule set
 * the defaults apply (2.4 km run, 12:00 target).
 */
class FitnessStandardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: string, 2: float|null}>
     */
    public static function accepted(): array
    {
        return [
            'colon' => ['lari_2400m', '12:30', 750],
            'dot' => ['lari_2400m', '11.05', 665],
            'apostrophe' => ['lari_2400m', "9'59", 599],
            'digits only' => ['lari_2400m', '1230', 750],
            'three digits' => ['lari_2400m', '959', 599],
            'blank' => ['lari_2400m', '  ', null],
            'count' => ['push_up', '35', 35],
            'decimal comma' => ['berat_badan', '52,5', 52.5],
            'decimal dot' => ['tinggi_badan', '160.4', 160.4],
        ];
    }

    #[DataProvider('accepted')]
    public function test_it_parses_typed_values(string $type, string $input, ?float $expected): void
    {
        $this->assertSame($expected === null ? null : (float) $expected, FitnessStandard::parse($type, $input));
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function rejected(): array
    {
        return [
            'seconds over 59' => ['lari_2400m', '12:75'],
            'too fast' => ['lari_2400m', '2:10'],
            'text' => ['lari_2400m', 'dua belas'],
            'fraction of a push-up' => ['push_up', '12,5'],
            'too short' => ['tinggi_badan', '90'],
            'too heavy' => ['berat_badan', '250'],
        ];
    }

    #[DataProvider('rejected')]
    public function test_it_rejects_impossible_values(string $type, string $input): void
    {
        $this->expectException(InvalidArgumentException::class);

        FitnessStandard::parse($type, $input);
    }

    public function test_it_formats_and_compares_with_a_target(): void
    {
        $this->assertSame('12:00', FitnessStandard::format('lari_2400m', 720));
        $this->assertSame('9:05', FitnessStandard::format('lari_2400m', 545));
        $this->assertSame('52,5', FitnessStandard::format('berat_badan', 52.5));

        $run = ['target' => 720.0, 'lowerIsBetter' => true];
        $this->assertTrue(FitnessStandard::meets($run, 720));
        $this->assertFalse(FitnessStandard::meets($run, 721));
        $this->assertFalse(FitnessStandard::meets(['target' => 35.0, 'lowerIsBetter' => false], 34));
    }

    public function test_no_target_is_invented_without_a_rule_set(): void
    {
        $run = FitnessStandard::measure('lari_2400m');

        $this->assertNull($run['target']);
        $this->assertNull(FitnessStandard::meets($run, 700));
    }

    public function test_interview_result_needs_average_and_floor(): void
    {
        $scores = fn (array $values) => array_combine(InterviewRubric::keys(), $values);

        $this->assertSame('siap', InterviewRubric::result($scores([4, 4, 3, 4, 3, 3])));
        $this->assertSame('perlu_latihan', InterviewRubric::result($scores([4, 3, 3, 4, 3, 3])));
        $this->assertSame('perlu_latihan', InterviewRubric::result($scores([5, 5, 5, 5, 5, 1])));
        $this->assertSame(3.33, InterviewRubric::average($scores([4, 3, 3, 4, 3, 3])));
    }
}

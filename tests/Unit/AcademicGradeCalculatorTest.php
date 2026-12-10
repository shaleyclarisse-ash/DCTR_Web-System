<?php

namespace Tests\Unit;

use App\Support\AcademicGradeCalculator;
use PHPUnit\Framework\TestCase;

class AcademicGradeCalculatorTest extends TestCase
{
    private function compute(array $scores, string $type = 'research_design_innovation'): ?array
    {
        $config = require __DIR__.'/../../config/grading.php';

        return (new AcademicGradeCalculator)->term($config['strengthened_shs_2026_v1'], $type, $scores);
    }

    public function test_every_transmutation_boundary_and_provisional_rounding(): void
    {
        $limits = [0, 468, 935, 1401, 1868, 2335, 2801, 3268, 3734, 4201, 4667, 5134, 5601, 6067, 6534, 7000, 7118, 7236, 7354, 7472, 7590, 7708, 7826, 7944, 8062, 8180, 8298, 8416, 8534, 8652, 8770, 8888, 9006, 9124, 9242, 9360, 9478, 9596, 9714, 9832, 9950];
        foreach ($limits as $i => $lower) {
            foreach ([$lower, ($limits[$i + 1] ?? 10001) - 1] as $value) {
                $this->assertSame(60 + $i, $this->compute(['ww' => [[$value, 10000]], 'pt' => [[$value, 10000]]])['grade']);
            }
        }
        $this->assertSame(75, $this->compute(['ww' => [[69995, 100000]], 'pt' => [[69995, 100000]]])['grade']);
    }

    public function test_all_classifications_and_unequal_exam_denominators(): void
    {
        $base = ['ww' => [[10, 10]], 'pt' => [[0, 20]]];
        $exams = ['st1' => [[1, 1]], 'st2' => [[0, 50]], 'term_exam' => [[10, 20]]];
        foreach (['core' => '35.00', 'other_academic' => '35.00', 'arts_sports_health_wellness' => '30.00', 'other_techpro' => '25.00'] as $type => $initial) {
            $this->assertSame($initial, $this->compute($base + $exams, $type)['initial']);
        }
        $this->assertSame('22.50', $this->compute($base + ['term_exam' => [[10, 20]]], 'field_exposure_apprenticeship_creative_production')['initial']);
        $this->assertSame('40.00', $this->compute($base)['initial']);
        $this->assertSame('20.00', $this->compute($base, 'work_immersion')['initial']);
        $this->assertNull($this->compute(['ww' => [[null, 10]], 'pt' => [[0, 10]]]));
        $this->assertNull($this->compute($base, 'core'));
    }

    public function test_out_of_range_score_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->compute(['ww' => [[11, 10]], 'pt' => [[0, 10]]]);
    }

    public function test_zero_based_version_uses_raw_initial_without_transmutation(): void
    {
        $policy = (require __DIR__.'/../../config/grading.php')['strengthened_shs_2026_v1'];
        $scores = ['ww'=>[[1,4],[4,6]], 'pt'=>[[1,2]]];
        $calculator = new AcademicGradeCalculator;
        $this->assertSame(70,$calculator->term($policy,'research_design_innovation',$scores)['grade']);
        $this->assertSame(50,$calculator->term($policy+['method'=>'zero_based'],'research_design_innovation',$scores)['grade']);
    }

    public function test_nonpositive_maximum_and_negative_score_are_invalid(): void
    {
        foreach ([[1,0],[-1,10]] as $pair) {
            try {
                $this->compute(['ww'=>[$pair],'pt'=>[[1,1]]]);
                $this->fail('Invalid assessment accepted.');
            } catch (\InvalidArgumentException $error) {
                $this->assertNotEmpty($error->getMessage());
            }
        }
    }
}

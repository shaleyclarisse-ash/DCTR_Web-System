<?php

namespace App\Support;

use Brick\Math\BigRational;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

final class AcademicGradeCalculator
{
    /** Each component contains [raw score, maximum] pairs. Missing evidence yields no grade. */
    public function term(array $policy, string $classification, array $activities): ?array
    {
        $weights = $policy['weights'][$classification] ?? [];
        if (count($weights) !== 3 || min($weights) < 0 || array_sum($weights) !== 100) {
            throw new InvalidArgumentException('Invalid subject grading weights.');
        }

        $parts = ['ww' => $weights[0], 'pt' => $weights[1]];
        if ($weights[2] > 0) {
            $examShares = $classification === 'field_exposure_apprenticeship_creative_production'
                ? ['term_exam' => 100]
                : ['st1' => 30, 'st2' => 30, 'term_exam' => 40];
            $examShares = $policy['exams'][$classification] ?? $examShares;
            if (array_sum($examShares) !== 100) {
                throw new InvalidArgumentException('Examination weights must total 100%.');
            }
            foreach ($examShares as $exam => $share) {
                $parts[$exam] = BigRational::of($weights[2])->multipliedBy($share)->dividedBy(100);
            }
        }
        if (array_diff_key($activities, $parts)) {
            throw new InvalidArgumentException('Unexpected assessment component.');
        }

        $initial = BigRational::of(0);
        $examPoints = BigRational::of(0);
        $components = [];
        foreach ($parts as $component => $weight) {
            $rows = $activities[$component] ?? [];
            if (! $rows) {
                return null;
            }
            if (! in_array($component, ['ww', 'pt'], true) && count($rows) !== 1) {
                throw new InvalidArgumentException('Each examination requires one score.');
            }
            $raw = $maximum = BigRational::of(0);
            foreach ($rows as [$score, $possible]) {
                $possible = BigRational::of($possible);
                if (! $possible->isPositive()) {
                    throw new InvalidArgumentException('Maximum must be positive.');
                }
                if ($score === null) {
                    return null;
                }
                $score = BigRational::of($score);
                if ($score->isNegative() || $score->isGreaterThan($possible)) {
                    throw new InvalidArgumentException('Score is outside the allowed range.');
                }
                $raw = $raw->plus($score);
                $maximum = $maximum->plus($possible);
            }
            $ratio = $raw->dividedBy($maximum);
            $weighted = $ratio->multipliedBy($weight);
            $components[$component] = ['percentage' => (string) $ratio->multipliedBy(100)->toScale(2, RoundingMode::HalfUp),
                'weighted' => (string) $weighted->toScale(2, RoundingMode::HalfUp)];
            $initial = $initial->plus($weighted);
            if (isset($examShares[$component])) {
                $examPoints = $examPoints->plus($weighted);
            }
        }
        if ($weights[2] > 0) {
            $components['ex total'] = [
                'percentage' => (string) $examPoints->multipliedBy(100)->dividedBy($weights[2])->toScale(2, RoundingMode::HalfUp),
                'weighted' => (string) $examPoints->toScale(2, RoundingMode::HalfUp),
            ];
        }
        $rounded = $initial->toScale(2, RoundingMode::HalfUp);
        $hundredths = $rounded->multipliedBy(100)->toInt();
        $grade = $rounded->toScale(0, RoundingMode::HalfUp)->toInt();
        $bounds = ($policy['method'] ?? 'transmuted') === 'zero_based' ? [] : $policy['lower_bounds'];
        foreach ($bounds as $index => $bound) {
            if ($hundredths < $bound) {
                break;
            }
            $grade = 60 + $index;
        }

        return ['components' => $components, 'initial' => (string) $rounded, 'grade' => $grade];
    }
}

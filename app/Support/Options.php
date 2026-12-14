<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Shared dropdown values and helpers. */
class Options
{
    public const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    /** Use the Philippine calendar day with the same midnight as Eloquent date casts. */
    public static function today(): \Illuminate\Support\Carbon
    {
        return \Illuminate\Support\Carbon::parse(now('Asia/Manila')->toDateString());
    }

    public static function make(array $values): array
    {
        return array_combine($values, $values);
    }

    public static function strands(): array
    {
        return [
            'ASSH' => 'Arts, Social Sciences, and Humanities (ASSH)',
            'STEM' => 'Science, Technology, Engineering, and Mathematics (STEM)',
            'B&E' => 'Business and Entrepreneurship (B&E)',
            'SHW' => 'Sports, Health, and Wellness (SHW)',
            'ASET' => 'Automotive and Small Engine Technologies (ASET)',
            'CBT' => 'Construction and Building Technologies (CBT)',
            'ABM' => 'ABM (legacy)',
            'HUMSS' => 'HUMSS (legacy)',
            'GAS' => 'GAS (legacy)',
            'TVL' => 'TVL (legacy)',
        ];
    }

    public static function days(): array
    {
        return self::make(self::DAYS);
    }

    public static function semesters(): array
    {
        return [
            '1st' => 'First Term',
            '2nd' => 'Second Term',
            '3rd' => 'Third Term',
        ];
    }

    public static function schoolYear(?CarbonInterface $date = null): string
    {
        $date ??= self::today();
        $start = $date->month >= 6 ? $date->year : $date->year - 1;

        return $start.'-'.($start + 1);
    }

    public static function normalizeSchoolYear(string $value): ?string
    {
        if (preg_match('~^([1-9]\d{3})[-/](\d{4})$~D', trim($value), $years)
            && (int) $years[2] === (int) $years[1] + 1) {
            return $years[1].'-'.$years[2];
        }

        return null;
    }
}

<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function term(string $year, string $semester = '1st'): \App\Models\AcademicTerm
    {
        return \App\Models\AcademicTerm::firstOrCreate(['school_year' => str_replace('/', '-', $year), 'semester' => $semester]);
    }
}

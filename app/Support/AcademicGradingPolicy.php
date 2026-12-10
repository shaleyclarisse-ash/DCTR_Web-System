<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class AcademicGradingPolicy
{
    public static function rules(int $id): array
    {
        $version = DB::table('grading_policies')->where('id', $id)->firstOrFail();
        $rules = ['method' => $version->method, 'weights' => [], 'inactive' => [], 'exams' => [], 'lower_bounds' => []];
        foreach (DB::table('grading_classifications')->where('grading_policy_id', $id)->get() as $class) {
            $parts = DB::table('grading_component_weights')->where('grading_classification_id', $class->id)->pluck('weight', 'component');
            $rules['weights'][$class->code] = [(int) $parts['ww'], (int) $parts['pt'], (int) $parts['ex']];
            $rules['exams'][$class->code] = $parts->except(['ww', 'pt', 'ex'])->all();
            if (! $class->enabled) {
                $rules['inactive'][] = $class->code;
            }
        }
        $rules['lower_bounds'] = DB::table('grading_transmutations')->where('grading_policy_id', $id)->orderBy('grade')->pluck('lower_hundredths')->all();

        return $rules;
    }
}

<?php

return [
    'strengthened_shs_2026_v1' => [
        'school_year' => '2026-2027',
        'grade_level' => 11,
        'passing_grade' => 75,
        'grading_terms' => 3,
        // Order: written/oral works, product/performance tasks, examinations.
        'weights' => [
            'core' => [20, 50, 30],
            'other_academic' => [20, 50, 30],
            'arts_sports_health_wellness' => [20, 60, 20],
            'field_exposure_apprenticeship_creative_production' => [15, 70, 15],
            'research_design_innovation' => [40, 60, 0],
            'other_techpro' => [15, 65, 20],
            'work_immersion' => [20, 80, 0],
        ],
        'inactive' => ['work_immersion'],
        // Annex D, Table 4. Inclusive lower bounds in hundredths, indexed from grade 60.
        'lower_bounds' => [
            0, 468, 935, 1401, 1868, 2335, 2801, 3268, 3734, 4201,
            4667, 5134, 5601, 6067, 6534, 7000, 7118, 7236, 7354, 7472,
            7590, 7708, 7826, 7944, 8062, 8180, 8298, 8416, 8534, 8652,
            8770, 8888, 9006, 9124, 9242, 9360, 9478, 9596, 9714, 9832, 9950,
        ],
    ],
];

<?php

return [
    'primary' => [
        'grades' => [
            ['min' => 70, 'grade' => 'A', 'remark' => 'Excellent'],
            ['min' => 60, 'grade' => 'B', 'remark' => 'Very Good'],
            ['min' => 50, 'grade' => 'C', 'remark' => 'Good'],
            ['min' => 45, 'grade' => 'D', 'remark' => 'Pass'],
            ['min' => 0,  'grade' => 'F', 'remark' => 'Fail'],
        ],
        'components' => [
            'ca1' => 20,
            'ca2' => 20,
            'exam' => 60,
        ],
    ],

    'secondary' => [
        // Placeholder for secondary grading config (GPA, weights etc.)
        'grades' => [
            ['min' => 70, 'grade' => 'A', 'remark' => 'Excellent'],
            ['min' => 60, 'grade' => 'B', 'remark' => 'Very Good'],
            ['min' => 50, 'grade' => 'C', 'remark' => 'Good'],
            ['min' => 45, 'grade' => 'D', 'remark' => 'Pass'],
            ['min' => 0,  'grade' => 'F', 'remark' => 'Fail'],
        ],
        'components' => [
            'ca1' => 20,
            'ca2' => 20,
            'exam' => 60,
        ],
        'grade_points' => [
            'A' => 5,
            'B' => 4,
            'C' => 3,
            'D' => 2,
            'E' => 1,
            'F' => 0,
        ],
        'min_pass_grade' => 'E',
        'default_credit_unit' => 1,
        'cache_ttl_seconds' => 3600,
    ],
];

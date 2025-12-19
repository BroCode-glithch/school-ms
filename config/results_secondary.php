<?php

return [
    // Default grade points mapping for secondary (can be overridden by ruleset later)
    'grade_points' => [
        'A' => 5,
        'B' => 4,
        'C' => 3,
        'D' => 2,
        'E' => 1,
        'F' => 0,
    ],

    // Default components and weights for secondary
    'components' => [
        'ca1' => 10,
        'ca2' => 10,
        'exam' => 80,
    ],

    // Passing grade (minimum grade considered pass)
    'min_pass_grade' => 'E',
];

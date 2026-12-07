<?php

return [
    'staff_tokens' => [
        'north-staff' => env('DEMO_NORTH_TOKEN'),
        'south-staff' => env('DEMO_SOUTH_TOKEN'),
    ],
    'schedule' => [
        ['code' => 'DEMO-A1', 'age_days' => 0, 'prerequisite' => null, 'interval_days' => null],
        ['code' => 'DEMO-A2', 'age_days' => 28, 'prerequisite' => 'DEMO-A1', 'interval_days' => 28],
    ],
];

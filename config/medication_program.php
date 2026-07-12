<?php

/**
 * Base medication program aligned with the farm's liquid chlorine chart.
 * Workers can still follow the printed chart; this mirrors it for digital guidance.
 */
return [

    'name' => 'Base Medication Program for Liquid Chlorine',
    'reference_population_per_house' => 40800,
    'cycle_days' => 35,
    'notes' => 'Clorox 6% target 3 PPM. Dosatron setting 2%. Final decisions remain with farm personnel.',

    'time_slots' => [
        'am' => ['label' => 'AM', 'window' => '6:00 AM – 12:00 PM'],
        'noon' => ['label' => 'Noon', 'window' => '12:00 PM – 2:00 PM'],
        'pm' => ['label' => 'PM', 'window' => '2:00 PM – 8:00 PM'],
        'pm2' => ['label' => 'PM2', 'window' => '9:00 PM – 6:00 AM'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Day-by-day schedule (flock age in days, starting at 0 on arrival day)
    |--------------------------------------------------------------------------
    */
    'days' => [
        0 => [
            'grams_per_bird' => 16,
            'bags_per_day' => 13.1,
            'vaccination' => null,
            'slots' => [
                'am' => ['substance' => 'Vit C + Electrolytes', 'dose_mll' => 0.5, 'water_liters' => 1200],
                'noon' => ['substance' => 'Levofloxacin', 'dose_mll' => 0.25, 'water_liters' => 400],
                'pm' => ['substance' => 'B-Complex', 'dose_mll' => 0.5, 'water_liters' => 1200],
                'pm2' => ['substance' => 'Plain drinking water', 'dose_mll' => 0, 'water_liters' => 800],
            ],
        ],
        1 => [
            'grams_per_bird' => 18,
            'bags_per_day' => 14.7,
            'vaccination' => null,
            'slots' => [
                'am' => ['substance' => 'Vit C + Electrolytes', 'dose_mll' => 0.5, 'water_liters' => 1250],
                'noon' => ['substance' => 'Levofloxacin', 'dose_mll' => 0.25, 'water_liters' => 420],
                'pm' => ['substance' => 'B-Complex', 'dose_mll' => 0.5, 'water_liters' => 1250],
                'pm2' => ['substance' => 'Plain drinking water', 'dose_mll' => 0, 'water_liters' => 820],
            ],
        ],
        2 => [
            'grams_per_bird' => 21,
            'bags_per_day' => 17.1,
            'vaccination' => null,
            'slots' => [
                'am' => ['substance' => 'Vit C + Electrolytes', 'dose_mll' => 0.5, 'water_liters' => 1300],
                'noon' => ['substance' => 'Levofloxacin', 'dose_mll' => 0.25, 'water_liters' => 440],
                'pm' => ['substance' => 'B-Complex', 'dose_mll' => 0.5, 'water_liters' => 1300],
                'pm2' => ['substance' => 'Plain drinking water', 'dose_mll' => 0, 'water_liters' => 850],
            ],
        ],
        3 => [
            'grams_per_bird' => 24,
            'bags_per_day' => 19.6,
            'vaccination' => null,
            'slots' => [
                'am' => ['substance' => 'Vit C + Electrolytes', 'dose_mll' => 0.5, 'water_liters' => 1350],
                'noon' => ['substance' => 'Levofloxacin', 'dose_mll' => 0.25, 'water_liters' => 460],
                'pm' => ['substance' => 'B-Complex', 'dose_mll' => 0.5, 'water_liters' => 1350],
                'pm2' => ['substance' => 'Plain drinking water', 'dose_mll' => 0, 'water_liters' => 880],
            ],
        ],
        4 => [
            'grams_per_bird' => 27,
            'bags_per_day' => 22.0,
            'vaccination' => null,
            'slots' => [
                'am' => ['substance' => 'Vit C + Electrolytes', 'dose_mll' => 0.5, 'water_liters' => 1400],
                'noon' => ['substance' => 'Levofloxacin', 'dose_mll' => 0.25, 'water_liters' => 480],
                'pm' => ['substance' => 'B-Complex', 'dose_mll' => 0.5, 'water_liters' => 1400],
                'pm2' => ['substance' => 'Plain drinking water', 'dose_mll' => 0, 'water_liters' => 900],
            ],
        ],
        5 => [
            'grams_per_bird' => 30,
            'bags_per_day' => 24.5,
            'vaccination' => null,
            'slots' => [
                'am' => ['substance' => 'Vit C + Electrolytes', 'dose_mll' => 0.5, 'water_liters' => 1450],
                'noon' => ['substance' => 'Levofloxacin', 'dose_mll' => 0.25, 'water_liters' => 500],
                'pm' => ['substance' => 'B-Complex', 'dose_mll' => 0.5, 'water_liters' => 1450],
                'pm2' => ['substance' => 'Plain drinking water', 'dose_mll' => 0, 'water_liters' => 920],
            ],
        ],
        7 => [
            'grams_per_bird' => 38,
            'bags_per_day' => 31.0,
            'vaccination' => 'ND + IB',
            'slots' => [
                'am' => ['substance' => 'Clorox water', 'dose_mll' => 0.05, 'water_liters' => 1600],
                'noon' => ['substance' => 'Plain drinking water', 'dose_mll' => 0, 'water_liters' => 520],
                'pm' => ['substance' => 'Clorox water', 'dose_mll' => 0.05, 'water_liters' => 1600],
                'pm2' => ['substance' => 'Plain drinking water', 'dose_mll' => 0, 'water_liters' => 1000],
            ],
        ],
        14 => [
            'grams_per_bird' => 62,
            'bags_per_day' => 50.6,
            'vaccination' => 'ND + IBD',
            'slots' => [
                'am' => ['substance' => 'Clorox water', 'dose_mll' => 0.05, 'water_liters' => 2200],
                'noon' => ['substance' => 'Plain drinking water', 'dose_mll' => 0, 'water_liters' => 700],
                'pm' => ['substance' => 'Clorox water', 'dose_mll' => 0.05, 'water_liters' => 2200],
                'pm2' => ['substance' => 'Plain drinking water', 'dose_mll' => 0, 'water_liters' => 1300],
            ],
        ],
    ],

    /*
    | Default chlorine-day pattern used from day 6 onward when no explicit day entry exists.
    */
    'chlorine_day_template' => [
        'vaccination' => null,
        'slots' => [
            'am' => ['substance' => 'Clorox water', 'dose_mll' => 0.05, 'water_liters' => 1800],
            'noon' => ['substance' => 'Plain drinking water', 'dose_mll' => 0, 'water_liters' => 550],
            'pm' => ['substance' => 'Clorox water', 'dose_mll' => 0.05, 'water_liters' => 1800],
            'pm2' => ['substance' => 'Plain drinking water', 'dose_mll' => 0, 'water_liters' => 1100],
        ],
    ],

];

<?php

return [
    'coach_model' => env('NUTRITION_COACH_MODEL'),
    'model' => env('FOOD_SCAN_MODEL'),
    'timeout' => (int) env('FOOD_SCAN_TIMEOUT', 30),
    'image_days' => (int) env('FOOD_SCAN_IMAGE_DAYS', 30),
    'input_usd_per_million' => env('FOOD_SCAN_INPUT_USD_PER_MILLION'),
    'output_usd_per_million' => env('FOOD_SCAN_OUTPUT_USD_PER_MILLION'),
    'openai' => [
        'key' => env('OPENAI_API_KEY'),
        'endpoint' => 'https://api.openai.com/v1/responses',
    ],
];

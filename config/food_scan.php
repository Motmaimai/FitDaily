<?php

return [
    'coach_model' => env('NUTRITION_COACH_MODEL'),
    'openai' => [
        'key' => env('OPENAI_API_KEY'),
        'endpoint' => 'https://api.openai.com/v1/responses',
    ],
];

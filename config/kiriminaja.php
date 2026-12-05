<?php

return [
    'api_token' => env('KIRIMINAJA_API_TOKEN'),
    'pin' => env('KIRIMINAJA_PIN'),
    'mode' => env('KIRIMINAJA_MODE', 'sandbox'),
    'base_url' => env(
        'KIRIMINAJA_BASE_URL', 
        env('KIRIMINAJA_MODE', 'sandbox') === 'production' 
            ? 'https://client.kiriminaja.com' 
            : 'https://tdev.kiriminaja.com'
    ),
    'timeout' => 30,
];

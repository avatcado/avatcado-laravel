<?php

declare(strict_types=1);

return [
    'api_key' => env('AVATCADO_API_KEY'),
    'base_url' => env('AVATCADO_BASE_URL', 'https://api.avatcado.com'),
    'timeout' => env('AVATCADO_TIMEOUT', 30),
    'total_timeout' => env('AVATCADO_TOTAL_TIMEOUT'),
    'max_retries' => env('AVATCADO_MAX_RETRIES', 0),
    'max_retry_delay' => env('AVATCADO_MAX_RETRY_DELAY', 60),
];

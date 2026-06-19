<?php

return [
    'cookieValidationKey' => getenv('COOKIE_VALIDATION_KEY') ?: 'dev-insecure-cookie-key-change-me',
    'cors' => [
        'origins' => array_filter(explode(',', (string) (getenv('CORS_ALLOW_ORIGINS') ?: ''))),
    ],
    'ingest' => [
        'maxBatchSize' => 1000,
    ],
    'scoring' => [
        'weights' => [
            'engaged' => 1.0,
            'distracted' => 0.5,
            'absent' => 0.0,
        ],
    ],
];

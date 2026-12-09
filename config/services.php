<?php

return [
    'django_overdue' => [
        'url' => rtrim(env('DJANGO_OVERDUE_SERVICE_URL', ''), '/'),
        'key' => env('DJANGO_OVERDUE_SERVICE_KEY', ''),
        'timeout' => (int) env('DJANGO_OVERDUE_SERVICE_TIMEOUT', 5),
    ],
];

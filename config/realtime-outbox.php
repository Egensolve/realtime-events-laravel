<?php

declare(strict_types=1);

use Egensolve\Realtime\LaravelOutbox\Support\OutboxTable;

return [
    












    'connection' => env('REALTIME_OUTBOX_CONNECTION'),

    


















    'table' => env('REALTIME_OUTBOX_TABLE', OutboxTable::DEFAULT),

    







    'batch_size' => (int) env('REALTIME_OUTBOX_BATCH_SIZE', 50),

    











    'lease_seconds' => (int) env('REALTIME_OUTBOX_LEASE_SECONDS', 30),

    








    'backoff' => [
        'base_seconds' => (int) env('REALTIME_OUTBOX_BACKOFF_BASE_SECONDS', 2),
        'cap_seconds' => (int) env('REALTIME_OUTBOX_BACKOFF_CAP_SECONDS', 300),
    ],

    








    'max_attempts' => (int) env('REALTIME_OUTBOX_MAX_ATTEMPTS', 20),

    










    'prune_published_after_hours' => (int) env('REALTIME_OUTBOX_PRUNE_PUBLISHED_AFTER_HOURS', 72),

    













    'dispatch_via_queue' => (bool) env('REALTIME_OUTBOX_DISPATCH_VIA_QUEUE', false),
    'queue_connection' => env('REALTIME_OUTBOX_QUEUE_CONNECTION'),
    'queue_name' => env('REALTIME_OUTBOX_QUEUE_NAME', 'realtime-outbox'),

    




























    'gateway' => [
         
         
         
         
        'base_url' => env('REALTIME_OUTBOX_GATEWAY_BASE_URL', 'https://realtime.egensolve.com'),
        'app_key' => env('REALTIME_OUTBOX_GATEWAY_APP_KEY'),
        'app_secret' => env('REALTIME_OUTBOX_GATEWAY_APP_SECRET'),
        'timeout_seconds' => (int) env('REALTIME_OUTBOX_GATEWAY_TIMEOUT_SECONDS', 5),
    ],
];

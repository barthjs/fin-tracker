<?php

declare(strict_types=1);

return [

    'stores' => [

        'database' => [
            'driver' => 'database',
            'connection' => env('DB_CACHE_CONNECTION'),
            'table' => env('DB_CACHE_TABLE', 'sys_cache'),
            'lock_connection' => env('DB_CACHE_LOCK_CONNECTION'),
            'lock_table' => env('DB_CACHE_LOCK_TABLE', 'sys_cache_locks'),
        ],

    ],

    'prefix' => 'fin-tracker-cache-',

    // No PHP objects are unserialized from the cache, so a leaked APP_KEY cannot start a gadget chain
    'serializable_classes' => false,

];

<?php

declare(strict_types=1);

return [

    'api_path' => 'api/v1',

    'info' => [
        'version' => env('APP_VERSION', 'dev'),
    ],

    'ui' => [
        'theme' => 'system',
    ],

    'middleware' => ['web'],

];

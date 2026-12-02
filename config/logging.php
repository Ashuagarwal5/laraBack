<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    |
    | Errors go to storage/logs/laravel.log. Set LOG_CHANNEL=daily in .env to
    | start a new file each day and keep the last 14.
    |
    */

    'default' => env('LOG_CHANNEL', 'single'),

    'channels' => [

        'single' => [
            'driver' => 'single',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'debug'),
        ],

        'daily' => [
            'driver' => 'daily',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => 14,
        ],

        // used by Laravel if the chosen channel cannot be set up
        'emergency' => [
            'path' => storage_path('logs/laravel.log'),
        ],

    ],

];

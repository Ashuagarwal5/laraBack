<?php

/*
|--------------------------------------------------------------------------
| Mobile API sign-in
|--------------------------------------------------------------------------
|
| After the OTP the app receives a token and sends it with every request.
|
| log      Requests without a valid token still work, and are recorded in
|          log_path. Use this while old app builds are still in use.
| enforce  Requests without a valid token are rejected with 401.
|
| Any value other than "log" enforces, so a typing mistake cannot leave the
| API open. Change it with API_AUTH_MODE in .env; if the config is cached,
| run "php artisan config:clear" afterwards.
|
*/

return [
    'mode' => env('API_AUTH_MODE', 'log'),

    'log_path' => storage_path('logs/api-auth.log'),
];

<?php

return [

  /*
  |--------------------------------------------------------------------------
  | Session inactivity (client-side warning / logout)
  |--------------------------------------------------------------------------
  */
    'session_warning_seconds' => (int) env('RIAMEL_SESSION_WARNING_SECONDS', 1500), // 25 min
    'session_inactivity_seconds' => (int) env('RIAMEL_SESSION_INACTIVITY_SECONDS', 1800), // 30 min

    /*
    |--------------------------------------------------------------------------
    | Login brute-force protection (web + API)
    |--------------------------------------------------------------------------
    */
    'login' => [
        'max_attempts_per_ip' => (int) env('RIAMEL_LOGIN_MAX_ATTEMPTS_IP', 10),
        'max_attempts_per_email' => (int) env('RIAMEL_LOGIN_MAX_ATTEMPTS_EMAIL', 5),
        'lockout_seconds' => (int) env('RIAMEL_LOGIN_LOCKOUT_SECONDS', 900),
    ],

    /*
    |--------------------------------------------------------------------------
    | Development quick login (web landing / login)
    |--------------------------------------------------------------------------
    |
    | One-click Manager / Secretary sign-in for local development only.
    | Defaults to enabled when APP_ENV=local. Never enable in production.
    |
    */
    'dev_quick_login' => env('RIAMEL_DEV_QUICK_LOGIN') !== null
        ? filter_var(env('RIAMEL_DEV_QUICK_LOGIN'), FILTER_VALIDATE_BOOLEAN)
        : env('APP_ENV') === 'local',

    /*
    |--------------------------------------------------------------------------
    | Visitor QR
    |--------------------------------------------------------------------------
    */
    'qr_expiry_hours' => (int) env('RIAMEL_QR_EXPIRY_HOURS', 24),

    /*
    |--------------------------------------------------------------------------
    | Farm identity used on generated operational reports
    |--------------------------------------------------------------------------
    */
    'farm_name' => env('RIAMEL_FARM_NAME', 'Riamel Poultry Farm'),
    'farm_address' => env('RIAMEL_FARM_ADDRESS', 'Kidapawan City, Cotabato, Philippines'),
    'system_version' => env('RIAMEL_SYSTEM_VERSION', '1.0'),

];

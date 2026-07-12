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

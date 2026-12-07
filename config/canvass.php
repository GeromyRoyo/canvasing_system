<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Organization
    |--------------------------------------------------------------------------
    |
    | Branding used on the dashboard, printed sheets and generated PDF files.
    |
    */

    'org_name' => env('CANVASS_ORG_NAME', 'Canvassing System'),

    'currency_symbol' => env('CANVASS_CURRENCY', '₱'),

    /*
    |--------------------------------------------------------------------------
    | Store selection rules
    |--------------------------------------------------------------------------
    |
    | A member must pick at least "min_stores" nearby stores for a canvass.
    | Only stores within "radius_km" of the member's location are suggested.
    |
    */

    'min_stores' => (int) env('CANVASS_MIN_STORES', 3),

    'max_stores' => (int) env('CANVASS_MAX_STORES', 5),

    'radius_km' => (float) env('CANVASS_RADIUS_KM', 25),

    'max_suggestions' => (int) env('CANVASS_MAX_SUGGESTIONS', 20),

    'featured_limit' => (int) env('CANVASS_FEATURED_LIMIT', 12),

    /*
    |--------------------------------------------------------------------------
    | Fallback location
    |--------------------------------------------------------------------------
    |
    | Used when the browser cannot provide a GPS location (permission denied,
    | desktop without location services, etc.). Coordinates default to the
    | seeded demo area (Villasis, Pangasinan).
    |
    */

    'default_lat' => (float) env('CANVASS_DEFAULT_LAT', 15.90130),

    'default_lng' => (float) env('CANVASS_DEFAULT_LNG', 120.58800),

    'default_label' => env('CANVASS_DEFAULT_LABEL', 'Villasis, Pangasinan (default area)'),

    /*
    |--------------------------------------------------------------------------
    | Saved files
    |--------------------------------------------------------------------------
    |
    | Every submitted canvass gets a PDF snapshot stored on the "local" disk
    | (storage/app/private). The head reviews and approves that saved file.
    |
    */

    'file_disk' => env('CANVASS_FILE_DISK', 'local'),

    'file_folder' => env('CANVASS_FILE_FOLDER', 'canvasses'),

];

<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Organization profile
    |--------------------------------------------------------------------------
    |
    | These values appear on generated request letters, RFQs and reports.
    |
    */

    'org_name' => env('CANVASS_ORG_NAME', 'Urdaneta Community Development Organization'),

    'org_address' => env('CANVASS_ORG_ADDRESS', 'Rizal Street, Poblacion, Urdaneta City, Pangasinan 2428, Philippines'),

    'org_email' => env('CANVASS_ORG_EMAIL', 'procurement@canvass.test'),

    'org_phone' => env('CANVASS_ORG_PHONE', '(075) 555-0100'),

    'currency_symbol' => env('CANVASS_CURRENCY', '₱'),

    /*
    |--------------------------------------------------------------------------
    | Canvassing rules
    |--------------------------------------------------------------------------
    */

    'required_suppliers' => 3,

    'quotation_deadline_days' => (int) env('CANVASS_DEADLINE_DAYS', 7),

    'max_quotation_document_kb' => (int) env('CANVASS_MAX_DOCUMENT_KB', 5120),

];

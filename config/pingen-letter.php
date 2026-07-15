<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Environment
    |--------------------------------------------------------------------------
    | Pingen offers a free staging (sandbox) environment that mails nothing.
    | Credentials are environment-specific — staging credentials will not
    | authenticate against production and vice versa.
    */
    'staging' => (bool) env('PINGEN_STAGING', true),

    /*
    |--------------------------------------------------------------------------
    | OAuth2 credentials (client_credentials grant)
    |--------------------------------------------------------------------------
    | Create a Developer-App in the Pingen web app to obtain these.
    */
    'client_id' => env('PINGEN_CLIENT_ID'),
    'client_secret' => env('PINGEN_CLIENT_SECRET'),
    'organisation_id' => env('PINGEN_ORGANISATION_ID'),

    /*
    |--------------------------------------------------------------------------
    | API hosts (rarely need changing)
    |--------------------------------------------------------------------------
    */
    'hosts' => [
        'identity' => [
            'production' => 'https://identity.pingen.com',
            'staging' => 'https://identity-staging.pingen.com',
        ],
        'api' => [
            'production' => 'https://api.pingen.com',
            'staging' => 'https://api-staging.pingen.com',
        ],
        'app' => [
            'production' => 'https://app.pingen.com',
            'staging' => 'https://app-staging.pingen.com',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Print & delivery defaults
    |--------------------------------------------------------------------------
    | delivery_product: cheap | fast | bulk | premium | registered
    | print_mode:       simplex | duplex
    | print_spectrum:   color | grayscale
    | address_position: left | right  (window-envelope side)
    */
    'defaults' => [
        'delivery_product' => env('PINGEN_DELIVERY_PRODUCT', 'cheap'),
        'print_mode' => env('PINGEN_PRINT_MODE', 'duplex'),
        'print_spectrum' => env('PINGEN_PRINT_SPECTRUM', 'color'),
        'address_position' => env('PINGEN_ADDRESS_POSITION', 'left'),
    ],

    /*
    |--------------------------------------------------------------------------
    | PDF merger driver
    |--------------------------------------------------------------------------
    | How cover + documents are merged and flattened into one FPDI-readable
    | PDF before A4 normalisation:
    |   'convertapi'  — cloud, no server binary, handles compressed PDFs (recommended)
    |   'ghostscript' — local `gs` binary, handles compressed PDFs
    |   'fpdi'        — pure PHP, but only reads simple/uncompressed PDFs
    */
    'merger' => env('PINGEN_MERGER', 'convertapi'),

    'convertapi' => [
        'secret' => env('CONVERTAPI_SECRET'),
    ],

    'ghostscript' => [
        'bin' => env('PINGEN_GS_BIN', 'gs'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Access-token cache TTL (seconds). Pingen tokens live ~12h.
    |--------------------------------------------------------------------------
    */
    'token_ttl' => (int) env('PINGEN_TOKEN_TTL', 43000),
];

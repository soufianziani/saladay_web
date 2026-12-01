<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Owner / Responsible Master PIN (Preserved)
    |--------------------------------------------------------------------------
    */
    'caisse_pin' => env('CAISSE_PIN', '171197'),

    /*
    |--------------------------------------------------------------------------
    | Progressive POS Authentication Enforcement
    |--------------------------------------------------------------------------
    | Set POS_REQUIRE_AUTH=true once employee accounts & PINs are configured
    | and tested on the POS terminal.
    */
    'require_auth' => (bool) env('POS_REQUIRE_AUTH', false),

    /*
    |--------------------------------------------------------------------------
    | Supported Interface Locales (FR / EN)
    |--------------------------------------------------------------------------
    */
    'supported_locales' => ['fr', 'en'],
    'default_locale' => 'fr',
];

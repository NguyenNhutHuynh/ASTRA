<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Feature Flags (Stage 4 Architecture)
    |--------------------------------------------------------------------------
    */
    'features' => [
        'marketplace_enabled' => env('ASTRA_MARKETPLACE_ENABLED', false),
        'billing_enabled' => env('ASTRA_BILLING_ENABLED', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Localization & Theme Defaults
    |--------------------------------------------------------------------------
    */
    'supported_locales' => ['vi', 'en'],
    'default_locale' => env('ASTRA_DEFAULT_LOCALE', 'vi'),
    'supported_themes' => ['dark', 'light'],
    'default_theme' => env('ASTRA_DEFAULT_THEME', 'dark'),

    /*
    |--------------------------------------------------------------------------
    | AI Provider Port Configuration (Ready for Stage 6+)
    |--------------------------------------------------------------------------
    */
    'ai' => [
        'provider' => env('AI_PROVIDER', 'gemini'),
        'gemini_api_key' => env('GEMINI_API_KEY'),
        'gemini_model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
    ],
];

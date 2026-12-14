<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Protection Anti-Bot (CAPTCHA)
    |--------------------------------------------------------------------------
    | Drivers supportés : 'turnstile' (Cloudflare), 'recaptcha' (Google), 'none'.
    | Si secret_key est vide, la vérification CAPTCHA est automatiquement inactive
    | afin de ne pas bloquer l'environnement local ou une démo non configurée.
    */
    'captcha' => [
        'driver' => env('CAPTCHA_DRIVER', 'turnstile'),
        'site_key' => env('CAPTCHA_SITE_KEY', ''),
        'secret_key' => env('CAPTCHA_SECRET_KEY', ''),
        'recaptcha_min_score' => (float) env('RECAPTCHA_MIN_SCORE', 0.5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Double Authentification (2FA TOTP)
    |--------------------------------------------------------------------------
    */
    'two_factor' => [
        'issuer' => env('APP_NAME', 'Scolaris'),
        'challenge_ttl_seconds' => (int) env('TWO_FACTOR_CHALLENGE_TTL', 300),
        'required_roles' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TWO_FACTOR_REQUIRED_ROLES', ''))
        ))),
    ],
];

<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Activation du cache du tableau de bord
    |--------------------------------------------------------------------------
    |
    | Détermine si les blocs du DashboardService doivent être mis en cache.
    |
    */
    'cache_enabled' => (bool) env('DASHBOARD_CACHE_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Durée de rétention (TTL) du cache en secondes
    |--------------------------------------------------------------------------
    |
    | Valeur par défaut : 600 secondes (10 minutes).
    |
    */
    'ttl' => (int) env('DASHBOARD_CACHE_TTL', 600),
];

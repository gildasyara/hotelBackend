<?php

/*
|--------------------------------------------------------------------------
| CORS : autorise le frontend Angular a appeler l'API
|--------------------------------------------------------------------------
|
| L'origine autorisee vient de FRONTEND_URL (.env), par defaut http://localhost:4200.
| Plusieurs origines peuvent etre separees par des virgules
| (ex. FRONTEND_URL=https://app.gestionhotel.com,https://admin.gestionhotel.com).
|
| L'authentification se fait par jeton "Bearer" (Sanctum) : pas de cookie,
| donc supports_credentials reste a false.
|
*/

return [

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_map('trim', explode(',', env('FRONTEND_URL', 'http://localhost:4200'))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => ['Content-Disposition'],

    'max_age' => 3600,

    'supports_credentials' => false,

];

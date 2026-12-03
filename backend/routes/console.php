<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Taches planifiees (lancees par "php artisan schedule:run" toutes les minutes en production)
|--------------------------------------------------------------------------
*/

// Supprime les jetons de connexion expires depuis plus de 24 h.
Schedule::command('sanctum:prune-expired --hours=24')->daily();

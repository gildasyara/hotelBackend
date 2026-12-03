<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes de l'API (prefixe /api)
|--------------------------------------------------------------------------
|
| - Routes publiques : sur la base centrale.
| - Routes metier d'un hotel : middleware ['auth:sanctum', 'hotel']
|   (authentification puis bascule sur la base de l'hotel de l'utilisateur).
|
*/

// Verification que l'API repond (utilise par la page d'accueil Angular pour tester le CORS).
Route::get('/ping', fn () => response()->json([
    'application' => config('app.name'),
    'statut' => 'OK',
]));

Route::middleware(['auth:sanctum', 'hotel'])->group(function () {
    // Utilisateur connecte + hotel courant (sera enrichi au module M1).
    Route::get('/moi', fn (Request $request) => response()->json([
        'utilisateur' => $request->user()->only(['idUtilisateur', 'nomPrenom', 'login', 'role']),
        'hotel' => tenant()?->only(['idSociete', 'designation']),
    ]));

    // Les routes des modules M2 a M6 (chambres, clients, reservations...) viendront ici.
});

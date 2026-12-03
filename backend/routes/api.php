<?php

use App\Http\Controllers\AuthentificationController;
use App\Http\Controllers\CompteController;
use App\Http\Controllers\UtilisateurController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes de l'API (prefixe /api)
|--------------------------------------------------------------------------
|
| - Routes publiques : base centrale uniquement.
| - Routes d'un hotel : ['auth:sanctum', 'hotel'] = jeton valide, compte actif, hotel actif,
|   puis bascule sur la base de l'hotel de l'utilisateur.
| - Restriction par role : 'role:GERANT' ou 'role:GERANT,COMPTABLE'.
|
*/

// ---------------------------------------------------------------------
// Public
// ---------------------------------------------------------------------

// Verification que l'API repond (page d'accueil Angular, supervision).
Route::get('/ping', fn () => response()->json([
    'application' => config('app.name'),
    'statut' => 'OK',
]));

Route::post('/inscription', [AuthentificationController::class, 'inscrire'])
    ->middleware('throttle:inscription');

Route::post('/connexion', [AuthentificationController::class, 'connecter'])
    ->middleware('throttle:connexion');

// ---------------------------------------------------------------------
// Utilisateur connecte
// ---------------------------------------------------------------------

// La deconnexion reste possible meme si le compte ou l'hotel vient d'etre desactive.
Route::post('/deconnexion', [AuthentificationController::class, 'deconnecter'])
    ->middleware('auth:sanctum');

Route::middleware(['auth:sanctum', 'hotel'])->group(function () {
    Route::get('/moi', [AuthentificationController::class, 'moi']);
    Route::put('/moi/mot-de-passe', [CompteController::class, 'changerMotDePasse']);

    // M1 : gestion des utilisateurs de l'hotel (gerant uniquement)
    Route::middleware('role:GERANT')->group(function () {
        Route::get('/utilisateurs', [UtilisateurController::class, 'index']);
        Route::post('/utilisateurs', [UtilisateurController::class, 'store']);
        Route::get('/utilisateurs/{idUtilisateur}', [UtilisateurController::class, 'show'])->whereNumber('idUtilisateur');
        Route::put('/utilisateurs/{idUtilisateur}', [UtilisateurController::class, 'update'])->whereNumber('idUtilisateur');
    });

    // Les routes des modules M2 a M6 (chambres, clients, reservations...) viendront ici.
});

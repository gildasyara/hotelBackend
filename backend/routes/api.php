<?php

use App\Http\Controllers\AbonnementController;
use App\Http\Controllers\admin\AdministrateurController;
use App\Http\Controllers\admin\FormuleAdminController;
use App\Http\Controllers\admin\HotelAdminController;
use App\Http\Controllers\admin\SauvegardeAdminController;
use App\Http\Controllers\AuthentificationController;
use App\Http\Controllers\CategorieChambreController;
use App\Http\Controllers\ChambreController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CompteController;
use App\Http\Controllers\EtatController;
use App\Http\Controllers\HotelController;
use App\Http\Controllers\OccupationController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\SauvegardeController;
use App\Http\Controllers\TableauDeBordController;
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
| - 'abonnement' : abonnement expire (grace depassee) = consultation seule (M7).
| - Espace administrateur de la plateforme : prefixe /admin, ['auth:sanctum', 'admin'].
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

Route::middleware(['auth:sanctum', 'hotel', 'abonnement'])->group(function () {
    Route::get('/moi', [AuthentificationController::class, 'moi']);
    Route::put('/moi/mot-de-passe', [CompteController::class, 'changerMotDePasse']);

    // M1 : gestion des utilisateurs de l'hotel (gerant uniquement)
    Route::middleware('role:GERANT')->group(function () {
        Route::get('/utilisateurs', [UtilisateurController::class, 'index']);
        Route::post('/utilisateurs', [UtilisateurController::class, 'store']);
        Route::get('/utilisateurs/{idUtilisateur}', [UtilisateurController::class, 'show'])->whereNumber('idUtilisateur');
        Route::put('/utilisateurs/{idUtilisateur}', [UtilisateurController::class, 'update'])->whereNumber('idUtilisateur');
    });

    // M2 : parametrage de l'hotel ------------------------------------
    // Lecture : tous les roles.
    Route::get('/hotel', [HotelController::class, 'show']);
    Route::get('/hotel/logo', [HotelController::class, 'afficherLogo']);
    Route::get('/categories', [CategorieChambreController::class, 'index']);
    Route::get('/chambres', [ChambreController::class, 'index']);
    Route::get('/chambres/{idChambre}', [ChambreController::class, 'show'])->whereNumber('idChambre');

    // Etat d'une chambre (apres le menage, maintenance) : gerant et receptionniste.
    Route::patch('/chambres/{idChambre}/etat', [ChambreController::class, 'changerEtat'])
        ->whereNumber('idChambre')
        ->middleware('role:GERANT,RECEPTIONNISTE');

    // Modification du parametrage : gerant.
    Route::middleware('role:GERANT')->group(function () {
        Route::put('/hotel', [HotelController::class, 'update']);
        Route::post('/hotel/logo', [HotelController::class, 'envoyerLogo']);
        Route::delete('/hotel/logo', [HotelController::class, 'supprimerLogo']);

        Route::post('/categories', [CategorieChambreController::class, 'store']);
        Route::put('/categories/{idCategorieChambre}', [CategorieChambreController::class, 'update'])->whereNumber('idCategorieChambre');
        Route::delete('/categories/{idCategorieChambre}', [CategorieChambreController::class, 'destroy'])->whereNumber('idCategorieChambre');

        Route::post('/chambres', [ChambreController::class, 'store']);
        Route::put('/chambres/{idChambre}', [ChambreController::class, 'update'])->whereNumber('idChambre');
        Route::delete('/chambres/{idChambre}', [ChambreController::class, 'destroy'])->whereNumber('idChambre');
    });

    // M3 : clients ----------------------------------------------------
    Route::get('/clients', [ClientController::class, 'index']);
    Route::get('/clients/{idClient}', [ClientController::class, 'show'])->whereNumber('idClient');

    Route::middleware('role:GERANT,RECEPTIONNISTE')->group(function () {
        Route::post('/clients', [ClientController::class, 'store']);
        Route::put('/clients/{idClient}', [ClientController::class, 'update'])->whereNumber('idClient');
    });

    Route::delete('/clients/{idClient}', [ClientController::class, 'destroy'])
        ->whereNumber('idClient')
        ->middleware('role:GERANT');

    // M4 : reservations ----------------------------------------------
    Route::get('/reservations', [ReservationController::class, 'index']);
    Route::get('/reservations/planning', [ReservationController::class, 'planning']);
    Route::get('/reservations/chambres-disponibles', [ReservationController::class, 'chambresDisponibles']);
    Route::get('/reservations/{idReservation}', [ReservationController::class, 'show'])->whereNumber('idReservation');

    Route::middleware('role:GERANT,RECEPTIONNISTE')->group(function () {
        Route::post('/reservations', [ReservationController::class, 'store']);
        Route::put('/reservations/{idReservation}', [ReservationController::class, 'update'])->whereNumber('idReservation');
        Route::patch('/reservations/{idReservation}/confirmer', [ReservationController::class, 'confirmer'])->whereNumber('idReservation');
        Route::patch('/reservations/{idReservation}/annuler', [ReservationController::class, 'annuler'])->whereNumber('idReservation');
    });

    // M5 : sejours (arrivee, versements, depart, documents) ---------
    Route::get('/occupations', [OccupationController::class, 'index']);
    Route::get('/occupations/{idOccupation}', [OccupationController::class, 'show'])->whereNumber('idOccupation');
    Route::get('/occupations/{idOccupation}/facture', [OccupationController::class, 'facture'])->whereNumber('idOccupation');
    Route::get('/occupations/{idOccupation}/fiche-police', [OccupationController::class, 'fichePolice'])->whereNumber('idOccupation');

    Route::middleware('role:GERANT,RECEPTIONNISTE')->group(function () {
        Route::post('/occupations', [OccupationController::class, 'store']);
        Route::put('/occupations/{idOccupation}', [OccupationController::class, 'update'])->whereNumber('idOccupation');
        Route::post('/occupations/{idOccupation}/paiements', [OccupationController::class, 'encaisser'])->whereNumber('idOccupation');
        Route::post('/occupations/{idOccupation}/depart', [OccupationController::class, 'depart'])
            ->whereNumber('idOccupation')
            ->name('occupations.depart');
    });

    Route::delete('/occupations/{idOccupation}/paiements/{idPaiementOccupation}', [OccupationController::class, 'supprimerPaiement'])
        ->whereNumber(['idOccupation', 'idPaiementOccupation'])
        ->middleware('role:GERANT');

    // M6 : tableau de bord et etats ------------------------------------
    // Tableau de bord : tous les roles (recettes seulement pour le gerant et le comptable).
    Route::get('/tableau-de-bord', [TableauDeBordController::class, 'index']);
    // Registre des clients presents : tous les roles (la reception le tient).
    Route::get('/etats/clients-presents', [EtatController::class, 'presents']);

    Route::middleware('role:GERANT,COMPTABLE')->group(function () {
        Route::get('/etats/recettes', [EtatController::class, 'recettes']);
        Route::get('/etats/sejours', [EtatController::class, 'sejours']);
    });
});

// ---------------------------------------------------------------------
// M7 / M8 : abonnement et sauvegarde de l'hotel (gerant), meme en consultation seule
// ---------------------------------------------------------------------

Route::middleware(['auth:sanctum', 'hotel', 'role:GERANT'])->group(function () {
    Route::get('/abonnement', [AbonnementController::class, 'show']);
    Route::post('/abonnement/paiement-en-ligne', [AbonnementController::class, 'payerEnLigne'])->middleware('throttle:paiement');
    Route::get('/sauvegarde', [SauvegardeController::class, 'telecharger'])->middleware('throttle:sauvegarde');
});

// ---------------------------------------------------------------------
// M7 : espace administrateur de la plateforme
// ---------------------------------------------------------------------

Route::post('/admin/connexion', [AdministrateurController::class, 'connecter'])
    ->middleware('throttle:connexion');

// Nom d'un fichier de sauvegarde dans une URL (M8) : AAAA-MM-JJ_HHMMSS_TYPE.zip
Route::pattern('nom', '[0-9A-Z_-]+\.zip');

Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::get('/moi', [AdministrateurController::class, 'moi']);
    Route::post('/deconnexion', [AuthentificationController::class, 'deconnecter']);
    Route::get('/formules', [FormuleAdminController::class, 'index']);
    Route::put('/formules/{idFormule}', [FormuleAdminController::class, 'modifier'])->whereNumber('idFormule');
    Route::get('/hotels', [HotelAdminController::class, 'index']);
    Route::get('/hotels/{idSociete}', [HotelAdminController::class, 'show'])->whereNumber('idSociete');
    Route::post('/hotels/{idSociete}/paiements', [HotelAdminController::class, 'enregistrerPaiement'])->whereNumber('idSociete');
    Route::delete('/hotels/{idSociete}/paiements/{idPaiementAbonnement}', [HotelAdminController::class, 'annulerPaiement'])
        ->whereNumber(['idSociete', 'idPaiementAbonnement']);
    Route::post('/hotels/{idSociete}/utilisateurs/{idUtilisateur}/reinitialiser-mot-de-passe',
        [HotelAdminController::class, 'reinitialiserMotDePasse'])->whereNumber(['idSociete', 'idUtilisateur']);
    Route::patch('/hotels/{idSociete}/suspendre', [HotelAdminController::class, 'suspendre'])->whereNumber('idSociete');
    Route::patch('/hotels/{idSociete}/reactiver', [HotelAdminController::class, 'reactiver'])->whereNumber('idSociete');

    // M8 : sauvegardes
    Route::get('/hotels/{idSociete}/sauvegardes', [SauvegardeAdminController::class, 'index'])->whereNumber('idSociete');
    Route::post('/hotels/{idSociete}/sauvegardes', [SauvegardeAdminController::class, 'creer'])->whereNumber('idSociete');
    Route::get('/hotels/{idSociete}/sauvegardes/{nom}', [SauvegardeAdminController::class, 'telecharger'])
        ->whereNumber('idSociete');
    Route::post('/hotels/{idSociete}/sauvegardes/{nom}/restaurer', [SauvegardeAdminController::class, 'restaurer'])
        ->whereNumber('idSociete');
    Route::get('/sauvegardes', [SauvegardeAdminController::class, 'indexCentrale']);
    Route::post('/sauvegardes', [SauvegardeAdminController::class, 'creerCentrale']);
    Route::get('/sauvegardes/{nom}', [SauvegardeAdminController::class, 'telechargerCentrale']);
});

<?php

namespace App\Http\Middleware;

use App\Models\central\Utilisateur;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bascule le backend sur la base de l'hotel de l'utilisateur connecte.
 *
 * A placer APRES "auth:sanctum" :
 *   Route::middleware(['auth:sanctum', 'hotel'])->group(...)
 *
 * 1. L'utilisateur est identifie dans la base centrale (jeton Sanctum).
 * 2. On verifie que son compte et sa societe sont actifs.
 * 3. tenancy()->initialize() : la connexion par defaut devient celle de sa base (Societe.nomBase).
 */
class InitialiserHotel
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Utilisateur|null $utilisateur */
        $utilisateur = $request->user();

        if ($utilisateur === null) {
            abort(Response::HTTP_UNAUTHORIZED, 'Vous n\'êtes pas connecté.');
        }

        // Jeton d'un administrateur de la plateforme (M7) : il n'a pas d'hotel.
        if (! $utilisateur instanceof Utilisateur) {
            abort(Response::HTTP_FORBIDDEN, 'Cette page est réservée aux utilisateurs d\'un hôtel.');
        }

        if (! $utilisateur->actif) {
            abort(Response::HTTP_FORBIDDEN, 'Ce compte utilisateur est désactivé.');
        }

        $societe = $utilisateur->societe;

        if ($societe === null || ! $societe->estActive()) {
            abort(Response::HTTP_FORBIDDEN, 'Cet hôtel est suspendu. Contactez le support.');
        }

        tenancy()->initialize($societe);

        return $next($request);
    }
}

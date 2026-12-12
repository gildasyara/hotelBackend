<?php

namespace App\Http\Middleware;

use App\Models\central\Administrateur;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reserve une route aux administrateurs de la plateforme (M7). A placer apres "auth:sanctum".
 */
class EstAdministrateur
{
    public function handle(Request $request, Closure $next): Response
    {
        $administrateur = $request->user();

        if (! $administrateur instanceof Administrateur || ! $administrateur->actif) {
            abort(Response::HTTP_FORBIDDEN, 'Accès réservé à l\'administrateur de la plateforme.');
        }

        return $next($request);
    }
}

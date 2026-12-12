<?php

namespace App\Http\Controllers;

use App\Enums\TypeSauvegarde;
use App\Services\SauvegardeService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Le gerant telecharge une sauvegarde de son hotel (M8), meme en consultation seule :
 * un hotel garde toujours l'acces a ses donnees. La restauration est reservee a l'administrateur.
 */
class SauvegardeController extends Controller
{
    /** GET /api/sauvegarde : sauvegarde immediate de l'hotel, envoyee en telechargement. */
    public function telecharger(Request $request, SauvegardeService $sauvegardes): BinaryFileResponse
    {
        $societe = $request->user()->societe;
        $sauvegarde = $sauvegardes->sauvegarderHotel($societe, TypeSauvegarde::MANUELLE);

        return response()->download(
            $sauvegardes->chemin($societe, $sauvegarde['nom']),
            $sauvegardes->nomTelechargement($societe, $sauvegarde['nom']),
        );
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Resources\AbonnementResource;
use App\Models\central\Formule;
use App\Services\AbonnementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Abonnement de l'hotel, vu par son gerant (M7).
 */
class AbonnementController extends Controller
{
    public function __construct(private readonly AbonnementService $abonnements) {}

    /**
     * GET /api/abonnement : situation, utilisation des limites, historique, formules, comment payer.
     */
    public function show(Request $request): JsonResponse
    {
        $societe = $request->user()->societe;

        return response()->json([
            'situation' => $this->abonnements->situation($societe),
            'utilisation' => $this->abonnements->utilisation($societe),
            'historique' => AbonnementResource::collection(
                $societe->abonnements()->with(['formule', 'paiements'])->orderByDesc('dateFin')->get()
            ),
            'formules' => Formule::query()->orderBy('prixMensuel')->get()
                ->map(fn (Formule $formule) => $this->abonnements->formuleEnTableau($formule)),
            'contact' => config('gestionhotel.plateforme'),
        ]);
    }
}

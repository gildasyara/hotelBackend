<?php

namespace App\Http\Controllers;

use App\Enums\RoleUtilisateur;
use App\Http\Resources\OccupationResource;
use App\Http\Resources\ReservationResource;
use App\Services\TableauDeBordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tableau de bord (M6). Tous les roles ; les recettes seulement pour le gerant et le comptable.
 */
class TableauDeBordController extends Controller
{
    public function __construct(private readonly TableauDeBordService $service) {}

    /**
     * GET /api/tableau-de-bord
     */
    public function index(Request $request): JsonResponse
    {
        $voitRecettes = in_array($request->user()->role, [RoleUtilisateur::GERANT, RoleUtilisateur::COMPTABLE], true);

        return response()->json([
            'chambres' => $this->service->chambres(),
            'activite' => $this->service->activiteDuJour(),
            'arriveesAttendues' => ReservationResource::collection($this->service->arriveesAttendues()),
            'departsPrevus' => OccupationResource::collection($this->service->departsPrevus()),
            // Absent pour le receptionniste.
            'recettes' => $voitRecettes ? $this->service->recettes() : null,
        ]);
    }
}

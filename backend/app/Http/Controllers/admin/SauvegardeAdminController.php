<?php

namespace App\Http\Controllers\admin;

use App\Enums\TypeSauvegarde;
use App\Http\Controllers\Controller;
use App\Models\central\Societe;
use App\Services\SauvegardeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Espace administrateur (M8) : sauvegardes des hotels et de la base centrale.
 * La base centrale ne se restaure pas depuis l'interface (commande gestionhotel:restaurer --centrale).
 */
class SauvegardeAdminController extends Controller
{
    public function __construct(private readonly SauvegardeService $sauvegardes) {}

    /** GET /api/admin/hotels/{idSociete}/sauvegardes */
    public function index(int $idSociete): JsonResponse
    {
        return response()->json($this->sauvegardes->lister(Societe::query()->findOrFail($idSociete)));
    }

    /** POST /api/admin/hotels/{idSociete}/sauvegardes : sauvegarde immediate. */
    public function creer(int $idSociete): JsonResponse
    {
        $societe = Societe::query()->findOrFail($idSociete);
        $sauvegarde = $this->sauvegardes->sauvegarderHotel($societe, TypeSauvegarde::MANUELLE);

        return response()->json([
            'sauvegarde' => $sauvegarde,
            'sauvegardes' => $this->sauvegardes->lister($societe),
        ], Response::HTTP_CREATED);
    }

    /** GET /api/admin/hotels/{idSociete}/sauvegardes/{nom} : telechargement. */
    public function telecharger(int $idSociete, string $nom): BinaryFileResponse
    {
        $societe = Societe::query()->findOrFail($idSociete);

        return response()->download($this->sauvegardes->chemin($societe, $nom), $this->sauvegardes->nomTelechargement($societe, $nom));
    }

    /**
     * POST /api/admin/hotels/{idSociete}/sauvegardes/{nom}/restaurer
     * Corps : {confirmation} = nom exact de l'hotel, pour eviter une restauration par erreur.
     */
    public function restaurer(Request $request, int $idSociete, string $nom): JsonResponse
    {
        $societe = Societe::query()->findOrFail($idSociete);
        $request->validate(['confirmation' => ['required', 'string']]);

        if (trim((string) $request->input('confirmation')) !== $societe->designation) {
            throw ValidationException::withMessages([
                'confirmation' => 'Tapez exactement le nom de l\'hôtel pour confirmer la restauration.',
            ]);
        }

        $securite = $this->sauvegardes->restaurerHotel($societe, $nom);

        return response()->json([
            'message' => 'Restauration terminée. Les données d\'avant sont conservées dans la sauvegarde « Avant restauration ».',
            'sauvegardeDeSecurite' => $securite,
            'sauvegardes' => $this->sauvegardes->lister($societe),
        ]);
    }

    /** GET /api/admin/sauvegardes : sauvegardes de la base centrale. */
    public function indexCentrale(): JsonResponse
    {
        return response()->json($this->sauvegardes->lister(null));
    }

    /** POST /api/admin/sauvegardes */
    public function creerCentrale(): JsonResponse
    {
        $sauvegarde = $this->sauvegardes->sauvegarderCentrale(TypeSauvegarde::MANUELLE);

        return response()->json([
            'sauvegarde' => $sauvegarde,
            'sauvegardes' => $this->sauvegardes->lister(null),
        ], Response::HTTP_CREATED);
    }

    /** GET /api/admin/sauvegardes/{nom} */
    public function telechargerCentrale(string $nom): BinaryFileResponse
    {
        return response()->download($this->sauvegardes->chemin(null, $nom), $this->sauvegardes->nomTelechargement(null, $nom));
    }
}

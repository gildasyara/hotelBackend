<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\central\Formule;
use App\Models\central\Societe;
use App\Services\AbonnementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Formules d'abonnement, reglees par l'administrateur de la plateforme : prix mensuel et limites.
 *
 * Les formules ne se creent ni ne se suppriment ici : des abonnements y font reference, et la periode
 * d'essai utilise la formule Standard par son nom. Le nom d'une formule ne change donc pas non plus.
 */
class FormuleAdminController extends Controller
{
    public function __construct(private readonly AbonnementService $abonnements) {}

    /**
     * GET /api/admin/formules : les formules, du moins cher au plus cher, avec le nombre d'hotels
     * qui les utilisent aujourd'hui.
     */
    public function index(): JsonResponse
    {
        $hotelsParFormule = Societe::query()->get()
            ->countBy(fn (Societe $societe) => $this->abonnements->formuleEnVigueur($societe)->idFormule);

        return response()->json(Formule::query()->orderBy('prixMensuel')->get()
            ->map(fn (Formule $formule) => [
                ...$this->abonnements->formuleEnTableau($formule),
                'nombreHotels' => $hotelsParFormule->get($formule->idFormule, 0),
            ]));
    }

    /**
     * PUT /api/admin/formules/{idFormule} : { prixMensuel, nombreChambresMax (null = illimite), nombreUtilisateursMax }
     *
     * Le nouveau prix vaut pour les paiements suivants (chaque paiement garde son montant). Une limite
     * abaissee ne retire rien a un hotel qui la depasse deja : il ne peut simplement plus rien ajouter.
     * Ces hotels sont renvoyes dans "hotelsAuDessus".
     */
    public function modifier(Request $request, int $idFormule): JsonResponse
    {
        $formule = Formule::query()->findOrFail($idFormule);

        $donnees = $request->validate([
            'prixMensuel' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'nombreChambresMax' => ['present', 'nullable', 'integer', 'min:1', 'max:100000'],
            'nombreUtilisateursMax' => ['required', 'integer', 'min:1', 'max:10000'],
        ], [], [
            'prixMensuel' => 'prix mensuel',
            'nombreChambresMax' => 'nombre de chambres',
            'nombreUtilisateursMax' => "nombre d'utilisateurs",
        ]);

        $formule->update($donnees);

        return response()->json([
            ...$this->abonnements->formuleEnTableau($formule),
            'hotelsAuDessus' => $this->hotelsAuDessus($formule),
        ]);
    }

    /**
     * Hotels qui utilisent cette formule et depassent deja l'une de ses limites.
     *
     * @return list<array{idSociete: int, designation: string, chambres: int, utilisateurs: int}>
     */
    private function hotelsAuDessus(Formule $formule): array
    {
        return Societe::query()->orderBy('designation')->get()
            ->filter(fn (Societe $societe) => $this->abonnements->formuleEnVigueur($societe)->idFormule === $formule->idFormule)
            ->map(fn (Societe $societe) => [
                'idSociete' => $societe->idSociete,
                'designation' => $societe->designation,
                ...$this->abonnements->utilisation($societe),
            ])
            ->filter(fn (array $hotel) => ($formule->nombreChambresMax !== null && $hotel['chambres'] > $formule->nombreChambresMax)
                || $hotel['utilisateurs'] > $formule->nombreUtilisateursMax)
            ->values()
            ->all();
    }
}

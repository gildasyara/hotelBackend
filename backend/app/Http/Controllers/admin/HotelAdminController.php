<?php

namespace App\Http\Controllers\admin;

use App\Enums\ModePaiement;
use App\Enums\RoleUtilisateur;
use App\Http\Controllers\Controller;
use App\Http\Resources\AbonnementResource;
use App\Http\Resources\PaiementAbonnementResource;
use App\Models\central\Formule;
use App\Models\central\PaiementAbonnement;
use App\Models\central\Societe;
use App\Models\central\TransactionPaiement;
use App\Models\central\Utilisateur;
use App\Services\AbonnementService;
use App\Support\MotDePasseProvisoire;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * Espace administrateur de la plateforme (M7) : hotels, abonnements, paiements, suspension.
 */
class HotelAdminController extends Controller
{
    /** Tentatives de paiement en ligne affichees sur la fiche d'un hotel. */
    private const PAIEMENTS_EN_LIGNE_AFFICHES = 20;

    public function __construct(private readonly AbonnementService $abonnements) {}

    /**
     * GET /api/admin/hotels?recherche= : tous les hotels avec la situation de leur abonnement.
     */
    public function index(Request $request): JsonResponse
    {
        $recherche = trim((string) $request->query('recherche', ''));

        $societes = Societe::query()
            ->when($recherche !== '', fn ($requete) => $requete->where(fn ($ou) => $ou
                ->where('designation', 'like', "%{$recherche}%")
                ->orWhere('telephone', 'like', "%{$recherche}%")))
            ->orderBy('designation')
            ->get();

        return response()->json($societes->map(fn (Societe $societe) => $this->resume($societe))->values());
    }

    /**
     * GET /api/admin/hotels/{idSociete} : fiche d'un hotel, son utilisation et l'historique des paiements.
     */
    public function show(int $idSociete): JsonResponse
    {
        $societe = Societe::query()->findOrFail($idSociete);

        return response()->json([
            ...$this->resume($societe),
            'email' => $societe->email,
            'adresse' => $societe->adresse,
            'utilisation' => $this->abonnements->utilisation($societe),
            'utilisateurs' => $societe->utilisateurs()->orderByDesc('actif')->orderBy('nomPrenom')->get()
                ->map(fn (Utilisateur $u) => [
                    'idUtilisateur' => $u->idUtilisateur,
                    'nomPrenom' => $u->nomPrenom,
                    'login' => $u->login,
                    'role' => $u->role->value,
                    'roleLibelle' => $u->role->libelle(),
                    'actif' => $u->actif,
                    'motDePasseProvisoire' => $u->motDePasseProvisoire,
                ]),
            'historique' => AbonnementResource::collection(
                $societe->abonnements()->with(['formule', 'paiements.administrateur', 'paiements.transaction'])->orderByDesc('dateFin')->get()
            ),
            // Tentatives de paiement en ligne, reussies ou non (les plus recentes d'abord).
            'paiementsEnLigne' => TransactionPaiement::query()->with('formule')
                ->where('idSociete', $societe->idSociete)
                ->orderByDesc('idTransactionPaiement')
                ->limit(self::PAIEMENTS_EN_LIGNE_AFFICHES)
                ->get()
                ->map(fn (TransactionPaiement $t) => [
                    'idTransactionPaiement' => $t->idTransactionPaiement,
                    'date' => $t->dateCreation->toIso8601String(),
                    'reference' => $t->reference,
                    'referenceOperateur' => $t->referenceOperateur,
                    'operateurLibelle' => $t->operateur->libelle(),
                    'numeroTelephone' => $t->numeroTelephone,
                    'formule' => $t->formule->designation,
                    'nombreMois' => $t->nombreMois,
                    'montant' => (float) $t->montant,
                    'statut' => $t->statut->value,
                    'statutLibelle' => $t->statut->libelle(),
                    'message' => $t->message,
                ]),
        ]);
    }

    /**
     * POST /api/admin/hotels/{idSociete}/paiements : { idFormule, nombreMois, montant?, modePaiement, reference? }
     */
    public function enregistrerPaiement(Request $request, int $idSociete): JsonResponse
    {
        $societe = Societe::query()->findOrFail($idSociete);

        $donnees = $request->validate([
            'idFormule' => ['required', 'integer', Rule::exists(Formule::class, 'idFormule')],
            'nombreMois' => ['required', 'integer', 'min:1', 'max:'.AbonnementService::MOIS_MAX],
            'montant' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'modePaiement' => ['required', Rule::enum(ModePaiement::class)],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        $paiement = $this->abonnements->enregistrerPaiement($societe, $donnees, $request->user());

        return response()->json([
            'paiement' => new PaiementAbonnementResource($paiement),
            'abonnement' => new AbonnementResource($paiement->abonnement),
            'situation' => $this->abonnements->situation($societe),
        ], Response::HTTP_CREATED);
    }

    /**
     * DELETE /api/admin/hotels/{idSociete}/paiements/{idPaiementAbonnement} : paiement saisi par erreur.
     */
    public function annulerPaiement(int $idSociete, int $idPaiementAbonnement): JsonResponse
    {
        $societe = Societe::query()->findOrFail($idSociete);
        $paiement = PaiementAbonnement::query()->with('abonnement')->findOrFail($idPaiementAbonnement);

        $this->abonnements->annulerPaiement($societe, $paiement);

        return response()->json(['situation' => $this->abonnements->situation($societe)]);
    }

    /**
     * POST /api/admin/hotels/{idSociete}/utilisateurs/{idUtilisateur}/reinitialiser-mot-de-passe
     *
     * Gerant qui a oublie son mot de passe : un mot de passe provisoire est genere et renvoye UNE fois
     * (il n'est conserve que chiffre). L'administrateur le transmet au gerant, qui doit en choisir
     * un nouveau a sa connexion. Ses sessions ouvertes sont fermees.
     * Les autres comptes de l'hotel sont reinitialises par le gerant lui-meme.
     */
    public function reinitialiserMotDePasse(int $idSociete, int $idUtilisateur): JsonResponse
    {
        $societe = Societe::query()->findOrFail($idSociete);
        $utilisateur = $societe->utilisateurs()->findOrFail($idUtilisateur);

        if (! $utilisateur->aLeRole(RoleUtilisateur::GERANT)) {
            abort(Response::HTTP_UNPROCESSABLE_ENTITY, 'Seul le mot de passe d\'un gérant se réinitialise ici. '
                .'Les autres comptes sont réinitialisés par le gérant de l\'hôtel, dans « Utilisateurs ».');
        }

        $motDePasse = MotDePasseProvisoire::generer();
        $utilisateur->update(['motDePasse' => $motDePasse, 'motDePasseProvisoire' => true]);
        $utilisateur->tokens()->delete();

        return response()->json([
            'login' => $utilisateur->login,
            'motDePasseProvisoire' => $motDePasse,
        ]);
    }

    /**
     * PATCH /api/admin/hotels/{idSociete}/suspendre : plus aucun utilisateur ne peut se connecter.
     */
    public function suspendre(int $idSociete): JsonResponse
    {
        $societe = Societe::query()->findOrFail($idSociete);
        $this->abonnements->suspendre($societe);

        return response()->json($this->resume($societe->refresh()));
    }

    /**
     * PATCH /api/admin/hotels/{idSociete}/reactiver
     */
    public function reactiver(int $idSociete): JsonResponse
    {
        $societe = Societe::query()->findOrFail($idSociete);
        $this->abonnements->reactiver($societe);

        return response()->json($this->resume($societe->refresh()));
    }

    // ------------------------------------------------------------------

    private function resume(Societe $societe): array
    {
        $gerant = $societe->utilisateurs()->where('role', RoleUtilisateur::GERANT->value)->orderBy('idUtilisateur')->first();

        return [
            'idSociete' => $societe->idSociete,
            'designation' => $societe->designation,
            'telephone' => $societe->telephone,
            'dateInscription' => $societe->dateInscription?->toDateString(),
            'statut' => $societe->statut->value,
            'statutLibelle' => $societe->statut->libelle(),
            'gerant' => $gerant?->nomPrenom,
            'abonnement' => $this->abonnements->situation($societe),
        ];
    }
}

<?php

namespace App\Services;

use App\Enums\ModePaiement;
use App\Enums\StatutTransaction;
use App\Models\central\Formule;
use App\Models\central\Societe;
use App\Models\central\TransactionPaiement;
use App\Models\central\Utilisateur;
use App\Services\paiement\DemandePaiement;
use App\Services\paiement\PasserellePaiement;
use App\Services\paiement\PasserelleSimulation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Paiement en ligne de l'abonnement par le gerant (Orange Money, Moov Money, code OTP).
 *
 * 1. Le gerant choisit la formule et le nombre de mois ; le montant est calcule ici, jamais
 *    repris du navigateur.
 * 2. Il genere un code OTP sur son telephone, puis saisit son numero et ce code.
 * 3. Une TransactionPaiement EN_ATTENTE est creee, puis la passerelle transmet le paiement a l'operateur.
 * 4. Accepte : le paiement est enregistre comme s'il avait ete saisi par l'administrateur
 *    (nouvelle periode apres la fin des droits, aucun jour perdu) et la transaction devient REUSSIE.
 *    Refuse : la transaction devient ECHOUEE avec le motif.
 *    Sans reponse de l'operateur : elle reste EN_ATTENTE, a verifier par l'administrateur.
 */
class PaiementEnLigneService
{
    /**
     * Operateurs proposes aux hotels. Moov Money viendra quand sa documentation sera connue
     * (le code y est souvent envoye par Moov apres la demande : paiement en deux etapes).
     */
    public const OPERATEURS = [ModePaiement::ORANGE_MONEY];

    /** Une transaction en attente plus recente que ce delai bloque un nouveau paiement (double clic, deux onglets). */
    public const DELAI_TRANSACTION_EN_COURS_MINUTES = 2;

    public function __construct(
        private readonly PasserellePaiement $passerelle,
        private readonly AbonnementService $abonnements,
    ) {}

    /**
     * Ce que la page Abonnement du gerant doit savoir pour proposer le paiement en ligne.
     *
     * @return array{disponible: bool, simulation: bool, codeEssai: ?string, operateurs: list<array<string, string>>}
     */
    public function informations(): array
    {
        $simulation = $this->passerelle->estSimulation();

        return [
            'disponible' => $this->passerelle->estDisponible(),
            'simulation' => $simulation,
            'codeEssai' => $simulation ? PasserelleSimulation::CODE_ACCEPTE : null,
            'operateurs' => array_map(fn (ModePaiement $operateur) => [
                'valeur' => $operateur->value,
                'libelle' => $operateur->libelle(),
                'instruction' => (string) config('gestionhotel.paiementEnLigne.instructions.'.$operateur->value),
            ], self::OPERATEURS),
        ];
    }

    /**
     * @param  array{idFormule: int, nombreMois: int, operateur: string, numeroTelephone: string, codeOtp: string}  $donnees
     */
    public function payer(Societe $societe, Utilisateur $gerant, array $donnees): TransactionPaiement
    {
        if (! $this->passerelle->estDisponible()) {
            abort(Response::HTTP_CONFLICT, 'Le paiement en ligne n\'est pas disponible. Payez selon les indications de la page Abonnement.');
        }

        $formule = Formule::query()->findOrFail($donnees['idFormule']);
        $this->verifierFormule($societe, $formule);

        $nombreMois = (int) $donnees['nombreMois'];
        $montant = (int) round((float) $formule->prixMensuel * $nombreMois);
        if ($montant <= 0) {
            throw ValidationException::withMessages(['idFormule' => 'Cette formule ne se paie pas en ligne.']);
        }

        $transaction = $this->creerTransaction($societe, $gerant, $formule, $nombreMois, $montant, $donnees);
        $demande = new DemandePaiement(
            reference: $transaction->reference,
            operateur: $transaction->operateur,
            numeroTelephone: $transaction->numeroTelephone,
            codeOtp: $donnees['codeOtp'],
            montant: $montant,
        );

        try {
            $resultat = $this->passerelle->payer($demande);
        } catch (Throwable $erreur) {
            // On ne sait pas si le client a ete debite : la transaction reste EN_ATTENTE.
            Log::error('Paiement en ligne sans reponse de l\'operateur', ['reference' => $transaction->reference, 'erreur' => $erreur->getMessage()]);
            $transaction->update(['message' => 'Pas de réponse de l\'opérateur.']);
            abort(Response::HTTP_BAD_GATEWAY, "L'opérateur n'a pas répondu. Si votre compte a été débité, contactez la plateforme "
                ."en donnant la référence {$transaction->reference}. Sinon, réessayez dans quelques minutes.");
        }

        if (! $resultat->reussi) {
            $transaction->update([
                'statut' => StatutTransaction::ECHOUEE,
                'referenceOperateur' => $resultat->referenceOperateur,
                'message' => Str::limit((string) $resultat->message, 250),
            ]);
            throw ValidationException::withMessages(['codeOtp' => $resultat->message]);
        }

        // Le client est debite : la reference de l'operateur est gardee avant tout le reste.
        $transaction->update(['referenceOperateur' => $resultat->referenceOperateur]);

        try {
            DB::connection(config('tenancy.database.central_connection'))->transaction(function () use ($societe, $transaction, $formule, $nombreMois, $montant) {
                $paiement = $this->abonnements->enregistrerPaiement($societe, [
                    'idFormule' => $formule->idFormule,
                    'nombreMois' => $nombreMois,
                    'montant' => $montant,
                    'modePaiement' => $transaction->operateur->value,
                    'reference' => $transaction->referenceOperateur,
                ], null);

                $transaction->update([
                    'statut' => StatutTransaction::REUSSIE,
                    'idPaiementAbonnement' => $paiement->idPaiementAbonnement,
                ]);
            });
        } catch (Throwable $erreur) {
            Log::critical('Paiement en ligne accepte par l\'operateur mais non enregistre', [
                'reference' => $transaction->reference,
                'referenceOperateur' => $transaction->referenceOperateur,
                'erreur' => $erreur->getMessage(),
            ]);
            throw $erreur;
        }

        return $transaction->load('paiement.abonnement.formule');
    }

    // ------------------------------------------------------------------

    /**
     * La formule choisie doit convenir a l'hotel tel qu'il est : assez de chambres et d'utilisateurs.
     */
    private function verifierFormule(Societe $societe, Formule $formule): void
    {
        $utilisation = $this->abonnements->utilisation($societe);

        if ($formule->nombreChambresMax !== null && $utilisation['chambres'] > $formule->nombreChambresMax) {
            throw ValidationException::withMessages(['idFormule' => "Votre hôtel a {$utilisation['chambres']} chambres : "
                ."la formule {$formule->designation} en permet {$formule->nombreChambresMax} au plus. Choisissez une formule supérieure."]);
        }

        if ($utilisation['utilisateurs'] > $formule->nombreUtilisateursMax) {
            throw ValidationException::withMessages(['idFormule' => "Votre hôtel a {$utilisation['utilisateurs']} utilisateurs actifs : "
                ."la formule {$formule->designation} en permet {$formule->nombreUtilisateursMax} au plus. "
                .'Désactivez des comptes ou choisissez une formule supérieure.']);
        }
    }

    /**
     * Cree la transaction EN_ATTENTE, sauf si un paiement de l'hotel est deja en cours.
     *
     * @param  array{operateur: string, numeroTelephone: string}  $donnees
     */
    private function creerTransaction(Societe $societe, Utilisateur $gerant, Formule $formule, int $nombreMois, int $montant, array $donnees): TransactionPaiement
    {
        return DB::connection(config('tenancy.database.central_connection'))->transaction(function () use ($societe, $gerant, $formule, $nombreMois, $montant, $donnees) {
            // Deux demandes simultanees pour le meme hotel passent l'une apres l'autre.
            Societe::query()->whereKey($societe->idSociete)->lockForUpdate()->first();

            $enCours = TransactionPaiement::query()
                ->where('idSociete', $societe->idSociete)
                ->where('statut', StatutTransaction::EN_ATTENTE)
                ->where('dateCreation', '>=', now()->subMinutes(self::DELAI_TRANSACTION_EN_COURS_MINUTES))
                ->exists();

            if ($enCours) {
                abort(Response::HTTP_CONFLICT, 'Un paiement est déjà en cours pour votre hôtel. Patientez deux minutes, '
                    .'puis vérifiez votre abonnement avant de recommencer.');
            }

            return TransactionPaiement::create([
                'reference' => 'GH'.now()->format('ymd').'-'.Str::upper(Str::random(8)),
                'idSociete' => $societe->idSociete,
                'idUtilisateur' => $gerant->idUtilisateur,
                'idFormule' => $formule->idFormule,
                'nombreMois' => $nombreMois,
                'montant' => $montant,
                'operateur' => ModePaiement::from($donnees['operateur']),
                'numeroTelephone' => $donnees['numeroTelephone'],
                'statut' => StatutTransaction::EN_ATTENTE,
            ]);
        });
    }
}

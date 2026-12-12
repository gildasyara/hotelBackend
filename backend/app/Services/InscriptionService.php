<?php

namespace App\Services;

use App\Enums\RoleUtilisateur;
use App\Enums\StatutSociete;
use App\Models\central\Societe;
use App\Models\central\Utilisateur;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Inscription d'un nouvel hotel sur la plateforme.
 *
 * Etapes : Societe (base centrale) -> creation + migration de sa base -> premier utilisateur (GERANT)
 * -> periode d'essai (M7).
 *
 * La creation d'une base MySQL ne peut pas etre annulee par une transaction : si une etape echoue,
 * tout ce qui a ete cree est supprime a la main, pour ne jamais laisser un hotel a moitie inscrit.
 */
class InscriptionService
{
    public function __construct(private readonly AbonnementService $abonnements) {}

    /**
     * @param  array{designation: string, telephone: string, email?: ?string, adresse?: ?string}  $donneesHotel
     * @param  array{nomPrenom: string, login: string, motDePasse: string}  $donneesGerant
     * @return Utilisateur le gerant cree (avec sa societe chargee)
     */
    public function inscrire(array $donneesHotel, array $donneesGerant): Utilisateur
    {
        $societe = new Societe([
            'designation' => $donneesHotel['designation'],
            'telephone' => $donneesHotel['telephone'],
            'email' => $donneesHotel['email'] ?? null,
            'adresse' => $donneesHotel['adresse'] ?? null,
            'dateInscription' => today(),
            'statut' => StatutSociete::ACTIVE,
        ]);

        try {
            // Declenche la creation de la base de l'hotel et ses migrations (TenancyServiceProvider).
            $societe->save();

            $gerant = $societe->utilisateurs()->create([
                'nomPrenom' => $donneesGerant['nomPrenom'],
                'login' => $donneesGerant['login'],
                'motDePasse' => $donneesGerant['motDePasse'],
                'role' => RoleUtilisateur::GERANT,
                'actif' => true,
            ]);

            $this->abonnements->demarrerEssai($societe);
        } catch (Throwable $erreur) {
            $this->annuler($societe, $erreur);

            throw $erreur;
        }

        return $gerant->setRelation('societe', $societe);
    }

    /**
     * Supprime ce qui a ete cree par une inscription qui a echoue.
     */
    private function annuler(Societe $societe, Throwable $erreur): void
    {
        Log::error('Inscription annulee : '.$erreur->getMessage(), [
            'idSociete' => $societe->idSociete,
            'nomBase' => $societe->nomBase,
        ]);

        if (! $societe->exists) {
            return;
        }

        try {
            if (tenancy()->initialized) {
                tenancy()->end();
            }

            // Le nom de base est toujours neuf (voir TenancyServiceProvider::definirNomDesBases) :
            // si elle existe, c'est cette inscription qui l'a creee.
            $gestionnaire = $societe->database()->manager();
            if ($societe->nomBase !== null && $gestionnaire->databaseExists($societe->nomBase)) {
                $gestionnaire->deleteDatabase($societe);
            }

            $societe->abonnements()->delete();
            $societe->utilisateurs()->delete();
            $societe->delete();
        } catch (Throwable $erreurNettoyage) {
            Log::critical('Nettoyage incomplet apres une inscription annulee : '.$erreurNettoyage->getMessage(), [
                'idSociete' => $societe->idSociete,
                'nomBase' => $societe->nomBase,
            ]);
        }
    }
}

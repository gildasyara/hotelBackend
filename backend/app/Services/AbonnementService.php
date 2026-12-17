<?php

namespace App\Services;

use App\Enums\ModePaiement;
use App\Enums\StatutAbonnement;
use App\Enums\StatutSociete;
use App\Models\central\Abonnement;
use App\Models\central\Administrateur;
use App\Models\central\Formule;
use App\Models\central\PaiementAbonnement;
use App\Models\central\Societe;
use App\Models\hotel\Chambre;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Abonnements des hotels a la plateforme (M7).
 *
 * - A l'inscription : periode d'essai de 30 jours, avec les limites de la formule Standard.
 * - Un paiement (saisi par l'administrateur ou paye en ligne par le gerant) cree une nouvelle periode, qui commence apres la
 *   fin des droits en cours : l'hotel ne perd aucun jour deja paye ou offert.
 * - Apres la fin des droits : 7 jours de grace (tout fonctionne, avec un avertissement),
 *   puis consultation seule (lecture, impression ; aucun enregistrement).
 * - Limites de la formule en vigueur : nombre de chambres et d'utilisateurs actifs.
 *
 * L'etat (essai, actif, grace, expire) se deduit des dates : la colonne abonnement.statut dit
 * seulement si la periode a ete offerte (ESSAI) ou payee (ACTIF).
 */
class AbonnementService
{
    public const DUREE_ESSAI_JOURS = 30;

    public const FORMULE_ESSAI = 'Standard';

    public const JOURS_GRACE = 7;

    /** Avertissement affiche quand la fin des droits approche. */
    public const JOURS_ALERTE = 7;

    public const MOIS_MAX = 24;

    // Etats d'un hotel vis-a-vis de son abonnement.
    public const ESSAI = 'ESSAI';

    public const ACTIF = 'ACTIF';

    public const GRACE = 'GRACE';

    public const EXPIRE = 'EXPIRE';

    private const LIBELLES = [
        self::ESSAI => 'Période d\'essai',
        self::ACTIF => 'Abonnement actif',
        self::GRACE => 'Abonnement expiré (délai de grâce)',
        self::EXPIRE => 'Abonnement expiré : consultation seule',
    ];

    /**
     * Periode d'essai d'un hotel qui vient de s'inscrire.
     */
    public function demarrerEssai(Societe $societe, ?Carbon $debut = null): Abonnement
    {
        $debut = ($debut ?? Carbon::today())->copy()->startOfDay();

        return Abonnement::create([
            'idSociete' => $societe->idSociete,
            'idFormule' => $this->formuleEssai()->idFormule,
            'dateDebut' => $debut,
            'dateFin' => $debut->copy()->addDays(self::DUREE_ESSAI_JOURS - 1),
            'periodicite' => 1,
            'statut' => StatutAbonnement::ESSAI,
        ]);
    }

    /**
     * Hotels inscrits avant le module M7 (sans abonnement) : une periode d'essai a partir d'aujourd'hui.
     *
     * @return int nombre d'hotels concernes
     */
    public function demarrerEssaisManquants(): int
    {
        $societes = Societe::query()->whereDoesntHave('abonnements')->get();
        $societes->each(fn (Societe $societe) => $this->demarrerEssai($societe));

        return $societes->count();
    }

    /**
     * Situation de l'hotel : etat, formule en vigueur, fin des droits, message a afficher.
     *
     * @return array{etat: string, etatLibelle: string, lectureSeule: bool, alerte: bool, message: ?string,
     *               dateFin: ?string, joursRestants: ?int, finGrace: ?string, formule: array<string, mixed>}
     */
    public function situation(Societe $societe): array
    {
        $aujourdHui = Carbon::today();
        $abonnements = $this->abonnements($societe);
        $fin = $abonnements->max('dateFin');

        $courant = $abonnements->first(fn (Abonnement $a) => $a->dateDebut->lte($aujourdHui) && $a->dateFin->gte($aujourdHui));
        $finGrace = $fin?->copy()->addDays(self::JOURS_GRACE);

        if ($courant !== null) {
            $etat = $courant->statut === StatutAbonnement::ESSAI ? self::ESSAI : self::ACTIF;
        } elseif ($fin !== null && $fin->gte($aujourdHui)) {
            // Periode payee qui commence plus tard : ne se produit pas (les periodes se suivent).
            $etat = self::ACTIF;
        } elseif ($finGrace !== null && $finGrace->gte($aujourdHui)) {
            $etat = self::GRACE;
        } else {
            $etat = self::EXPIRE;
        }

        $joursRestants = $fin !== null && $fin->gte($aujourdHui) ? (int) $aujourdHui->diffInDays($fin) : null;
        $formule = $this->formuleEnVigueur($societe, $abonnements);

        return [
            'etat' => $etat,
            'etatLibelle' => self::LIBELLES[$etat],
            'lectureSeule' => $etat === self::EXPIRE,
            'alerte' => in_array($etat, [self::GRACE, self::EXPIRE], true)
                || ($joursRestants !== null && $joursRestants < self::JOURS_ALERTE),
            'message' => $this->message($etat, $fin, $finGrace, $joursRestants, $courant?->dateFin),
            'dateFin' => $fin?->toDateString(),
            'joursRestants' => $joursRestants,
            'finGrace' => $etat === self::GRACE ? $finGrace->toDateString() : null,
            'formule' => $this->formuleEnTableau($formule),
        ];
    }

    public function estEnLectureSeule(Societe $societe): bool
    {
        return $this->situation($societe)['lectureSeule'];
    }

    /**
     * Formule dont les limites s'appliquent : celle de la periode en cours, sinon de la derniere.
     *
     * @param  Collection<int, Abonnement>|null  $abonnements
     */
    public function formuleEnVigueur(Societe $societe, $abonnements = null): Formule
    {
        $abonnements ??= $this->abonnements($societe);
        $aujourdHui = Carbon::today();

        $abonnement = $abonnements->first(fn (Abonnement $a) => $a->dateDebut->lte($aujourdHui) && $a->dateFin->gte($aujourdHui))
            ?? $abonnements->sortByDesc('dateFin')->first();

        return $abonnement?->formule ?? $this->formuleEssai();
    }

    /**
     * Nombre de chambres et d'utilisateurs actifs de l'hotel.
     *
     * @return array{chambres: int, utilisateurs: int}
     */
    public function utilisation(Societe $societe): array
    {
        return [
            'chambres' => (int) $societe->run(fn () => Chambre::query()->count()),
            'utilisateurs' => $societe->utilisateurs()->where('actif', true)->count(),
        ];
    }

    /**
     * Refuse une chambre de plus que la formule ne le permet (a appeler dans la base de l'hotel).
     */
    public function verifierAjoutChambre(Societe $societe): void
    {
        $formule = $this->formuleEnVigueur($societe);

        if ($formule->nombreChambresMax !== null && Chambre::query()->count() >= $formule->nombreChambresMax) {
            abort(Response::HTTP_CONFLICT, "Votre formule {$formule->designation} permet {$formule->nombreChambresMax} chambres au plus. "
                .'Passez à une formule supérieure pour en ajouter.');
        }
    }

    /**
     * Refuse un utilisateur actif de plus que la formule ne le permet.
     */
    public function verifierAjoutUtilisateur(Societe $societe): void
    {
        $formule = $this->formuleEnVigueur($societe);

        if ($societe->utilisateurs()->where('actif', true)->count() >= $formule->nombreUtilisateursMax) {
            abort(Response::HTTP_CONFLICT, "Votre formule {$formule->designation} permet {$formule->nombreUtilisateursMax} utilisateurs actifs au plus "
                .'(gérant compris). Désactivez un compte ou passez à une formule supérieure.');
        }
    }

    /**
     * Paiement d'un abonnement : nouvelle periode de $nombreMois mois, qui commence le lendemain de
     * la fin des droits (ou aujourd'hui s'ils sont termines).
     * Saisi par l'administrateur, ou paye en ligne par le gerant ($administrateur null,
     * voir PaiementEnLigneService).
     *
     * @param  array{idFormule: int, nombreMois: int, montant?: ?float, modePaiement: string, reference?: ?string}  $donnees
     */
    public function enregistrerPaiement(Societe $societe, array $donnees, ?Administrateur $administrateur): PaiementAbonnement
    {
        return DB::connection(config('tenancy.database.central_connection'))->transaction(function () use ($societe, $donnees, $administrateur) {
            // Deux paiements saisis en meme temps pour le meme hotel se suivent au lieu de se chevaucher.
            Societe::query()->whereKey($societe->idSociete)->lockForUpdate()->first();

            $formule = Formule::query()->findOrFail($donnees['idFormule']);
            $nombreMois = (int) $donnees['nombreMois'];
            $finDesDroits = Abonnement::query()->where('idSociete', $societe->idSociete)->max('dateFin');

            $debut = Carbon::today();
            if ($finDesDroits !== null && Carbon::parse($finDesDroits)->gte($debut)) {
                $debut = Carbon::parse($finDesDroits)->addDay();
            }

            $abonnement = Abonnement::create([
                'idSociete' => $societe->idSociete,
                'idFormule' => $formule->idFormule,
                'dateDebut' => $debut,
                'dateFin' => $debut->copy()->addMonthsNoOverflow($nombreMois)->subDay(),
                'periodicite' => $nombreMois,
                'statut' => StatutAbonnement::ACTIF,
            ]);

            return PaiementAbonnement::create([
                'idAbonnement' => $abonnement->idAbonnement,
                'datePaiement' => now(),
                'montant' => round((float) ($donnees['montant'] ?? $formule->prixMensuel * $nombreMois), 2),
                'modePaiement' => ModePaiement::from($donnees['modePaiement']),
                'reference' => $donnees['reference'] ?? null,
                'idAdministrateur' => $administrateur?->idAdministrateur,
            ])->load('abonnement.formule');
        });
    }

    /**
     * Annule un paiement saisi par erreur : seulement le dernier (sa periode est la plus recente).
     */
    public function annulerPaiement(Societe $societe, PaiementAbonnement $paiement): void
    {
        $abonnement = $paiement->abonnement;
        $dernier = Abonnement::query()->where('idSociete', $societe->idSociete)->orderByDesc('dateFin')->first();

        if ($abonnement->idSociete !== $societe->idSociete || $dernier?->idAbonnement !== $abonnement->idAbonnement) {
            abort(Response::HTTP_CONFLICT, 'Seul le dernier paiement de l\'hôtel peut être annulé.');
        }

        DB::connection(config('tenancy.database.central_connection'))->transaction(function () use ($paiement, $abonnement) {
            $paiement->delete();
            // Une periode peut avoir plusieurs paiements (aucun aujourd'hui) : on ne la supprime que vide.
            if (! $abonnement->paiements()->exists()) {
                $abonnement->delete();
            }
        });
    }

    public function suspendre(Societe $societe): void
    {
        $societe->update(['statut' => StatutSociete::SUSPENDUE]);
        // Les sessions ouvertes sont fermees : chaque utilisateur devra se reconnecter (et sera refuse).
        $societe->utilisateurs()->each(fn ($utilisateur) => $utilisateur->tokens()->delete());
    }

    public function reactiver(Societe $societe): void
    {
        $societe->update(['statut' => StatutSociete::ACTIVE]);
    }

    /**
     * @return array<string, mixed>
     */
    public function formuleEnTableau(Formule $formule): array
    {
        return [
            'idFormule' => $formule->idFormule,
            'designation' => $formule->designation,
            'prixMensuel' => (float) $formule->prixMensuel,
            'nombreChambresMax' => $formule->nombreChambresMax,
            'nombreUtilisateursMax' => $formule->nombreUtilisateursMax,
        ];
    }

    // ------------------------------------------------------------------

    /**
     * @return Collection<int, Abonnement>
     */
    private function abonnements(Societe $societe)
    {
        return Abonnement::query()->with('formule')->where('idSociete', $societe->idSociete)->get();
    }

    private function formuleEssai(): Formule
    {
        return Formule::query()->where('designation', self::FORMULE_ESSAI)->first()
            ?? Formule::query()->orderBy('prixMensuel')->firstOrFail();
    }

    /**
     * @param  Carbon|null  $finPeriode  fin de la periode en cours (l'essai, s'il est deja suivi d'une periode payee)
     */
    private function message(string $etat, ?Carbon $fin, ?Carbon $finGrace, ?int $joursRestants, ?Carbon $finPeriode = null): ?string
    {
        $date = fn (?Carbon $jour) => $jour?->format('d/m/Y');
        $reste = $joursRestants === 0 ? 'se termine aujourd\'hui' : "se termine dans {$joursRestants} jour(s), le {$date($fin)}";

        return match ($etat) {
            // Essai deja suivi d'une periode payee (paiement pendant l'essai) : les deux dates.
            self::ESSAI => $finPeriode !== null && $fin !== null && $fin->gt($finPeriode)
                ? "Période d'essai gratuite jusqu'au {$date($finPeriode)}, puis abonnement payé jusqu'au {$date($fin)}."
                : "Période d'essai gratuite : elle {$reste}.",
            self::ACTIF => $joursRestants !== null && $joursRestants < self::JOURS_ALERTE
                ? "Votre abonnement {$reste}. Pensez à le renouveler."
                : null,
            self::GRACE => "Votre abonnement a expiré le {$date($fin)}. Vous pouvez encore tout utiliser jusqu'au "
                ."{$date($finGrace)} ; ensuite le logiciel passera en consultation seule.",
            default => $fin === null
                ? 'Cet hôtel n\'a pas d\'abonnement : consultation seule.'
                : "Votre abonnement a expiré le {$date($fin)} : consultation seule. "
                    .'Renouvelez-le pour enregistrer de nouvelles opérations.',
        };
    }
}

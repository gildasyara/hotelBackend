<?php

namespace App\Console\Commands;

use App\Models\central\Societe;
use App\Services\SauvegardeService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Restaure un hotel ou la base centrale a partir d'une sauvegarde (M8) :
 *
 *   php artisan gestionhotel:restaurer --hotel=3       choix parmi les sauvegardes de l'hotel n° 3
 *   php artisan gestionhotel:restaurer --centrale      choix parmi les sauvegardes de la base centrale
 *
 * Une sauvegarde "Avant restauration" est faite juste avant : on peut toujours revenir en arriere.
 * La base centrale (comptes, abonnements de TOUS les hotels) ne se restaure que par cette commande.
 */
class Restaurer extends Command
{
    protected $signature = 'gestionhotel:restaurer
        {--hotel= : idSociete de l\'hotel a restaurer}
        {--centrale : restaurer la base centrale}
        {--fichier= : nom du fichier de sauvegarde (sinon, choix dans la liste)}';

    protected $description = 'Restaure un hotel ou la base centrale a partir d\'une sauvegarde';

    public function handle(SauvegardeService $sauvegardes): int
    {
        $societe = null;

        if ($this->option('hotel') !== null) {
            $societe = Societe::query()->find($this->option('hotel'));
            if ($societe === null) {
                $this->error('Aucun hôtel n° '.$this->option('hotel').'. Liste des hôtels : php artisan tenants:list');

                return self::FAILURE;
            }
        } elseif (! $this->option('centrale')) {
            $this->error('Précisez --hotel=<idSociete> ou --centrale.');

            return self::FAILURE;
        }

        $sujet = $societe === null ? 'la base centrale (comptes et abonnements de TOUS les hôtels)' : "l'hôtel « {$societe->designation} »";
        $liste = $sauvegardes->lister($societe);

        if ($liste === []) {
            $this->error('Aucune sauvegarde pour '.$sujet.'.');

            return self::FAILURE;
        }

        $nom = $this->option('fichier') ?? $this->choice('Sauvegarde à restaurer', array_column($liste, 'nom'), 0);

        $this->warn("Toutes les données actuelles de {$sujet} vont être remplacées par celles de {$nom}.");
        if (! $this->confirm('Continuer ?', false)) {
            $this->line('Restauration annulée.');

            return self::SUCCESS;
        }

        try {
            $securite = $societe === null ? $sauvegardes->restaurerCentrale($nom) : $sauvegardes->restaurerHotel($societe, $nom);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Restauration terminée. Les données d'avant sont dans la sauvegarde {$securite['nom']}.");

        return self::SUCCESS;
    }
}

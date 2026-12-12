<?php

namespace App\Console\Commands;

use App\Enums\TypeSauvegarde;
use App\Models\central\Societe;
use App\Services\SauvegardeService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Sauvegarde les donnees (M8) :
 *
 *   php artisan gestionhotel:sauvegarder               base centrale + tous les hotels
 *   php artisan gestionhotel:sauvegarder --hotel=3     uniquement l'hotel n° 3
 *   php artisan gestionhotel:sauvegarder --centrale    uniquement la base centrale
 *
 * Lancee chaque nuit par le planificateur avec --automatique : les sauvegardes sont alors de type
 * AUTOMATIQUE et les plus anciennes (au-dela de SAUVEGARDE_CONSERVATION_JOURS) sont supprimees.
 */
class Sauvegarder extends Command
{
    protected $signature = 'gestionhotel:sauvegarder
        {--hotel= : idSociete de l\'hotel a sauvegarder}
        {--centrale : sauvegarder uniquement la base centrale}
        {--automatique : sauvegarde planifiee (supprime ensuite les sauvegardes trop anciennes)}';

    protected $description = 'Sauvegarde la base centrale et les bases des hotels (fichiers .zip)';

    public function handle(SauvegardeService $sauvegardes): int
    {
        $type = $this->option('automatique') ? TypeSauvegarde::AUTOMATIQUE : TypeSauvegarde::MANUELLE;

        try {
            if ($this->option('hotel') !== null) {
                $societe = Societe::query()->find($this->option('hotel'));
                if ($societe === null) {
                    $this->error('Aucun hôtel n° '.$this->option('hotel').'. Liste des hôtels : php artisan tenants:list');

                    return self::FAILURE;
                }
                $this->line('Hôtel '.$societe->designation.' : '.$sauvegardes->sauvegarderHotel($societe, $type)['nom']);

                return self::SUCCESS;
            }

            if ($this->option('centrale')) {
                $this->line('Base centrale : '.$sauvegardes->sauvegarderCentrale($type)['nom']);

                return self::SUCCESS;
            }
        } catch (Throwable $e) {
            $this->error('Sauvegarde impossible : '.$e->getMessage());

            return self::FAILURE;
        }

        $resultat = $sauvegardes->toutSauvegarder($type, fn (string $libelle) => $this->line("  sauvegardé : {$libelle}"));

        foreach ($resultat['echecs'] as $echec) {
            $this->error("  ÉCHEC : {$echec}");
        }

        if ($this->option('automatique')) {
            $this->line('  anciennes sauvegardes supprimées : '.$sauvegardes->purger());
        }

        $this->info($resultat['reussies'].' sauvegarde(s) dans '.config('gestionhotel.sauvegardes.dossier'));

        return $resultat['echecs'] === [] ? self::SUCCESS : self::FAILURE;
    }
}

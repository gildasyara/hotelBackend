<?php

namespace App\Models\central;

use App\Casts\DateSansHeure;
use App\Enums\StatutAbonnement;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Abonnement d'une Societe a une Formule.
 *
 * @property int $idAbonnement
 * @property Carbon $dateDebut
 * @property Carbon $dateFin
 * @property int $periodicite Duree en mois
 * @property StatutAbonnement $statut ESSAI (offert a l'inscription) ou ACTIF (paye) ;
 *                                    l'expiration se deduit de dateFin (voir AbonnementService)
 * @property int $idSociete
 * @property int $idFormule
 * @property-read Formule $formule
 */
class Abonnement extends ModeleCentral
{
    protected $table = 'abonnement';

    protected $primaryKey = 'idAbonnement';

    protected $fillable = [
        'dateDebut',
        'dateFin',
        'periodicite',
        'statut',
        'idSociete',
        'idFormule',
    ];

    protected function casts(): array
    {
        return [
            'dateDebut' => DateSansHeure::class,
            'dateFin' => DateSansHeure::class,
            'periodicite' => 'integer',
            'statut' => StatutAbonnement::class,
        ];
    }

    public function societe(): BelongsTo
    {
        return $this->belongsTo(Societe::class, 'idSociete', 'idSociete');
    }

    public function formule(): BelongsTo
    {
        return $this->belongsTo(Formule::class, 'idFormule', 'idFormule');
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(PaiementAbonnement::class, 'idAbonnement', 'idAbonnement');
    }
}

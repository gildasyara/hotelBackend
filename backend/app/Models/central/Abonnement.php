<?php

namespace App\Models\central;

use App\Enums\StatutAbonnement;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Abonnement d'une Societe a une Formule.
 *
 * @property int $idAbonnement
 * @property \Illuminate\Support\Carbon $dateDebut
 * @property \Illuminate\Support\Carbon $dateFin
 * @property int $periodicite  Duree en mois
 * @property StatutAbonnement $statut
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
            'dateDebut' => 'date',
            'dateFin' => 'date',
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

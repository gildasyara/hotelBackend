<?php

namespace App\Models\hotel;

use App\Casts\DateSansHeure;
use App\Enums\ModePaiement;
use App\Enums\StatutReservation;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Reservation d'une chambre.
 *
 * @property int $idReservation
 * @property string $numeroReservation
 * @property int $nombreNuitees
 * @property string $prixNuitee
 * @property string $montantTotal
 * @property string $avancePayee
 * @property string $resteAPayer
 * @property ModePaiement|null $modePaiement
 * @property StatutReservation $statut
 */
class Reservation extends ModeleHotel
{
    protected $table = 'reservation';

    protected $primaryKey = 'idReservation';

    protected $fillable = [
        'numeroReservation',
        'dateReservation',
        'dateArriveePrevue',
        'heureArriveePrevue',
        'nombreNuitees',
        'nombrePersonnes',
        'prixNuitee',
        'montantTotal',
        'avancePayee',
        'resteAPayer',
        'modePaiement',
        'statut',
        'dateDepartPrevue',
        'heureDepartPrevue',
        'idClient',
        'idChambre',
    ];

    protected $attributes = [
        'statut' => 'EN_ATTENTE',
    ];

    protected function casts(): array
    {
        return [
            'dateReservation' => DateSansHeure::class,
            'dateArriveePrevue' => DateSansHeure::class,
            'dateDepartPrevue' => DateSansHeure::class,
            'nombreNuitees' => 'integer',
            'nombrePersonnes' => 'integer',
            'prixNuitee' => 'decimal:2',
            'montantTotal' => 'decimal:2',
            'avancePayee' => 'decimal:2',
            'resteAPayer' => 'decimal:2',
            'modePaiement' => ModePaiement::class,
            'statut' => StatutReservation::class,
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'idClient', 'idClient');
    }

    public function chambre(): BelongsTo
    {
        return $this->belongsTo(Chambre::class, 'idChambre', 'idChambre');
    }

    public function occupation(): HasOne
    {
        return $this->hasOne(Occupation::class, 'idReservation', 'idReservation');
    }
}

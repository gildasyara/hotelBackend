<?php

namespace App\Models\hotel;

use App\Casts\DateSansHeure;
use App\Enums\ModePaiement;
use App\Enums\MoyenTransport;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Occupation d'une chambre (sejour effectif, check-in / check-out).
 *
 * @property int $idOccupation
 * @property string $numeroOccupation
 * @property int $nombreNuitees
 * @property string $prixNuitee
 * @property string $montantTotal
 * @property string $montantVerse
 * @property ModePaiement|null $modePaiement
 * @property MoyenTransport|null $moyenTransport
 * @property int|null $idReservation
 */
class Occupation extends ModeleHotel
{
    protected $table = 'occupation';

    protected $primaryKey = 'idOccupation';

    protected $fillable = [
        'numeroOccupation',
        'dateArrivee',
        'heureArrivee',
        'nombreNuitees',
        'nombrePersonnes',
        'prixNuitee',
        'montantTotal',
        'montantVerse',
        'modePaiement',
        'dateDepart',
        'heureDepart',
        'provenance',
        'destination',
        'motif',
        'moyenTransport',
        'immatriculation',
        'idClient',
        'idChambre',
        'idReservation',
    ];

    protected function casts(): array
    {
        return [
            'dateArrivee' => DateSansHeure::class,
            'dateDepart' => DateSansHeure::class,
            'nombreNuitees' => 'integer',
            'nombrePersonnes' => 'integer',
            'prixNuitee' => 'decimal:2',
            'montantTotal' => 'decimal:2',
            'montantVerse' => 'decimal:2',
            'modePaiement' => ModePaiement::class,
            'moyenTransport' => MoyenTransport::class,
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

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'idReservation', 'idReservation');
    }
}

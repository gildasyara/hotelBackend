<?php

namespace App\Models\hotel;

use App\Casts\DateSansHeure;
use App\Enums\MoyenTransport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Occupation d'une chambre (sejour effectif, check-in / check-out).
 *
 * - En cours tant que dateDepart est vide ; nombreNuitees est alors le nombre de nuits prevues.
 * - Au depart, nombreNuitees et montantTotal deviennent ceux des nuits reellement passees.
 * - montantVerse est la somme des versements (paiementoccupation).
 *
 * @property int $idOccupation
 * @property string $numeroOccupation
 * @property Carbon $dateArrivee
 * @property string $heureArrivee
 * @property int $nombreNuitees
 * @property int $nombrePersonnes
 * @property string $prixNuitee
 * @property string $montantTotal
 * @property string $montantVerse
 * @property Carbon|null $dateDepart
 * @property string|null $heureDepart
 * @property MoyenTransport|null $moyenTransport
 * @property int $idClient
 * @property int $idChambre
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

    protected $attributes = [
        'montantVerse' => 0,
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

    public function paiements(): HasMany
    {
        return $this->hasMany(PaiementOccupation::class, 'idOccupation', 'idOccupation')
            ->orderBy('datePaiement')
            ->orderBy('idPaiementOccupation');
    }

    /** Sejours en cours (client pas encore parti). */
    public function scopeEnCours(Builder $requete): void
    {
        $requete->whereNull('dateDepart');
    }

    public function estEnCours(): bool
    {
        return $this->dateDepart === null;
    }

    /** Depart prevu : arrivee + nuits prevues. */
    public function dateDepartPrevue(): Carbon
    {
        return $this->dateArrivee->copy()->addDays($this->nombreNuitees);
    }

    public function resteAPayer(): float
    {
        return round((float) $this->montantTotal - (float) $this->montantVerse, 2);
    }
}

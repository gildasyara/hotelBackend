<?php

namespace App\Models\hotel;

use App\Enums\ModePaiement;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Versement d'un sejour (negatif pour un remboursement du trop-percu).
 *
 * @property int $idPaiementOccupation
 * @property int $idOccupation
 * @property Carbon $datePaiement
 * @property string $montant
 * @property ModePaiement $modePaiement
 * @property string|null $libelle
 * @property int|null $idUtilisateur
 */
class PaiementOccupation extends ModeleHotel
{
    protected $table = 'paiementoccupation';

    protected $primaryKey = 'idPaiementOccupation';

    protected $fillable = [
        'idOccupation',
        'datePaiement',
        'montant',
        'modePaiement',
        'libelle',
        'idUtilisateur',
    ];

    protected function casts(): array
    {
        return [
            'datePaiement' => 'datetime',
            'montant' => 'decimal:2',
            'modePaiement' => ModePaiement::class,
        ];
    }

    public function occupation(): BelongsTo
    {
        return $this->belongsTo(Occupation::class, 'idOccupation', 'idOccupation');
    }
}

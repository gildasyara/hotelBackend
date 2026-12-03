<?php

namespace App\Models\central;

use App\Enums\ModePaiement;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Paiement d'un abonnement.
 *
 * @property int $idPaiementAbonnement
 * @property \Illuminate\Support\Carbon $datePaiement
 * @property string $montant
 * @property ModePaiement $modePaiement
 * @property string|null $reference
 */
class PaiementAbonnement extends ModeleCentral
{
    protected $table = 'paiementabonnement';

    protected $primaryKey = 'idPaiementAbonnement';

    protected $fillable = [
        'datePaiement',
        'montant',
        'modePaiement',
        'reference',
        'idAbonnement',
    ];

    protected function casts(): array
    {
        return [
            'datePaiement' => 'datetime',
            'montant' => 'decimal:2',
            'modePaiement' => ModePaiement::class,
        ];
    }

    public function abonnement(): BelongsTo
    {
        return $this->belongsTo(Abonnement::class, 'idAbonnement', 'idAbonnement');
    }
}

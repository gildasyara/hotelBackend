<?php

namespace App\Models\central;

use App\Enums\ModePaiement;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Paiement d'un abonnement.
 *
 * @property int $idPaiementAbonnement
 * @property Carbon $datePaiement
 * @property string $montant
 * @property ModePaiement $modePaiement
 * @property string|null $reference
 * @property int $idAbonnement
 * @property int|null $idAdministrateur administrateur qui a saisi le paiement (null : paye en ligne)
 * @property-read TransactionPaiement|null $transaction paiement en ligne d'origine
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
        'idAdministrateur',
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

    public function transaction(): HasOne
    {
        return $this->hasOne(TransactionPaiement::class, 'idPaiementAbonnement', 'idPaiementAbonnement');
    }

    public function administrateur(): BelongsTo
    {
        return $this->belongsTo(Administrateur::class, 'idAdministrateur', 'idAdministrateur');
    }
}

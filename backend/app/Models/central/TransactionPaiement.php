<?php

namespace App\Models\central;

use App\Enums\ModePaiement;
use App\Enums\StatutTransaction;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Paiement en ligne d'un abonnement (Orange Money, Moov Money), tente par le gerant.
 *
 * @property int $idTransactionPaiement
 * @property string $reference reference de la plateforme, envoyee a l'operateur
 * @property int $idSociete
 * @property int|null $idUtilisateur gerant qui a paye
 * @property int $idFormule
 * @property int $nombreMois
 * @property string $montant
 * @property ModePaiement $operateur
 * @property string $numeroTelephone
 * @property StatutTransaction $statut
 * @property string|null $referenceOperateur
 * @property string|null $message motif du refus
 * @property int|null $idPaiementAbonnement paiement enregistre si la transaction a reussi
 * @property Carbon $dateCreation
 * @property-read Formule $formule
 */
class TransactionPaiement extends ModeleCentral
{
    protected $table = 'transactionpaiement';

    protected $primaryKey = 'idTransactionPaiement';

    protected $fillable = [
        'reference',
        'idSociete',
        'idUtilisateur',
        'idFormule',
        'nombreMois',
        'montant',
        'operateur',
        'numeroTelephone',
        'statut',
        'referenceOperateur',
        'message',
        'idPaiementAbonnement',
    ];

    protected function casts(): array
    {
        return [
            'nombreMois' => 'integer',
            'montant' => 'decimal:2',
            'operateur' => ModePaiement::class,
            'statut' => StatutTransaction::class,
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

    public function paiement(): BelongsTo
    {
        return $this->belongsTo(PaiementAbonnement::class, 'idPaiementAbonnement', 'idPaiementAbonnement');
    }
}

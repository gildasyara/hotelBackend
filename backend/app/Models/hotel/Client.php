<?php

namespace App\Models\hotel;

use App\Enums\TypePiece;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Client de l'hotel (donnees de la fiche de police).
 *
 * @property int $idClient
 * @property string $nomPrenom
 * @property TypePiece|null $typePiece
 */
class Client extends ModeleHotel
{
    protected $table = 'client';

    protected $primaryKey = 'idClient';

    protected $fillable = [
        'nomPrenom',
        'dateNaissance',
        'lieuNaissance',
        'nationalite',
        'profession',
        'adresse',
        'typePiece',
        'numeroPiece',
        'dateDelivrancePiece',
        'lieuDelivrancePiece',
        'telephone',
    ];

    protected function casts(): array
    {
        return [
            'dateNaissance' => 'date',
            'dateDelivrancePiece' => 'date',
            'typePiece' => TypePiece::class,
        ];
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'idClient', 'idClient');
    }

    public function occupations(): HasMany
    {
        return $this->hasMany(Occupation::class, 'idClient', 'idClient');
    }
}

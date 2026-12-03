<?php

namespace App\Models\hotel;

use App\Enums\EtatChambre;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Chambre de l'hotel.
 *
 * @property int $idChambre
 * @property string $numeroChambre
 * @property int $nombreLits
 * @property int $capacite
 * @property bool $climatisation
 * @property bool $television
 * @property bool $ventile
 * @property string $prix
 * @property EtatChambre $etat
 * @property int $idCategorieChambre
 */
class Chambre extends ModeleHotel
{
    protected $table = 'chambre';

    protected $primaryKey = 'idChambre';

    protected $fillable = [
        'numeroChambre',
        'nombreLits',
        'capacite',
        'climatisation',
        'television',
        'ventile',
        'prix',
        'etat',
        'idCategorieChambre',
    ];

    protected $attributes = [
        'etat' => 'LIBRE',
    ];

    protected function casts(): array
    {
        return [
            'nombreLits' => 'integer',
            'capacite' => 'integer',
            'climatisation' => 'boolean',
            'television' => 'boolean',
            'ventile' => 'boolean',
            'prix' => 'decimal:2',
            'etat' => EtatChambre::class,
        ];
    }

    public function categorieChambre(): BelongsTo
    {
        return $this->belongsTo(CategorieChambre::class, 'idCategorieChambre', 'idCategorieChambre');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'idChambre', 'idChambre');
    }

    public function occupations(): HasMany
    {
        return $this->hasMany(Occupation::class, 'idChambre', 'idChambre');
    }

    public function estLibre(): bool
    {
        return $this->etat === EtatChambre::LIBRE;
    }
}

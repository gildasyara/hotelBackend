<?php

namespace App\Models\hotel;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Categorie de chambre (Standard, Suite, VIP...).
 *
 * @property int $idCategorieChambre
 * @property string $designation
 */
class CategorieChambre extends ModeleHotel
{
    protected $table = 'categoriechambre';

    protected $primaryKey = 'idCategorieChambre';

    protected $fillable = [
        'designation',
    ];

    public function chambres(): HasMany
    {
        return $this->hasMany(Chambre::class, 'idCategorieChambre', 'idCategorieChambre');
    }
}

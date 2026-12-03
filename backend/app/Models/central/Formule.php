<?php

namespace App\Models\central;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Formule d'abonnement (Basique, Standard, Premium...).
 *
 * @property int $idFormule
 * @property string $designation
 * @property string $prixMensuel
 * @property int|null $nombreChambresMax  NULL = illimite
 * @property int $nombreUtilisateursMax
 */
class Formule extends ModeleCentral
{
    protected $table = 'formule';

    protected $primaryKey = 'idFormule';

    protected $fillable = [
        'designation',
        'prixMensuel',
        'nombreChambresMax',
        'nombreUtilisateursMax',
    ];

    protected function casts(): array
    {
        return [
            'prixMensuel' => 'decimal:2',
            'nombreChambresMax' => 'integer',
            'nombreUtilisateursMax' => 'integer',
        ];
    }

    public function abonnements(): HasMany
    {
        return $this->hasMany(Abonnement::class, 'idFormule', 'idFormule');
    }

    public function chambresIllimitees(): bool
    {
        return $this->nombreChambresMax === null;
    }
}

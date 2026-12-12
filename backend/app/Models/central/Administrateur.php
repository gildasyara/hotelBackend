<?php

namespace App\Models\central;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Administrateur de la plateforme (base CENTRALE) : gere les hotels et leurs abonnements (M7).
 * Il n'appartient a aucun hotel. Compte cree par : php artisan gestionhotel:admin
 *
 * @property int $idAdministrateur
 * @property string $nomPrenom
 * @property string $login
 * @property bool $actif
 */
class Administrateur extends Authenticatable
{
    use CentralConnection, HasApiTokens;

    const CREATED_AT = 'dateCreation';

    const UPDATED_AT = 'dateModification';

    protected $table = 'administrateur';

    protected $primaryKey = 'idAdministrateur';

    protected $authPasswordName = 'motDePasse';

    protected $rememberTokenName = '';

    protected $fillable = [
        'nomPrenom',
        'login',
        'motDePasse',
        'actif',
    ];

    protected $hidden = [
        'motDePasse',
    ];

    protected $attributes = [
        'actif' => true,
    ];

    protected function casts(): array
    {
        return [
            'motDePasse' => 'hashed',
            'actif' => 'boolean',
        ];
    }
}

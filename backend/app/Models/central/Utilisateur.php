<?php

namespace App\Models\central;

use App\Enums\RoleUtilisateur;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Utilisateur de la plateforme (base CENTRALE), rattache a une Societe.
 * Authentification par login + motDePasse, jetons d'API Sanctum.
 *
 * @property int $idUtilisateur
 * @property string $nomPrenom
 * @property string $login
 * @property RoleUtilisateur $role
 * @property bool $actif
 * @property bool $motDePasseProvisoire vrai tant que l'utilisateur n'a pas choisi son propre mot de passe
 * @property int $idSociete
 * @property-read Societe $societe
 */
class Utilisateur extends Authenticatable
{
    use CentralConnection, HasApiTokens;

    const CREATED_AT = 'dateCreation';

    const UPDATED_AT = 'dateModification';

    protected $table = 'utilisateur';

    protected $primaryKey = 'idUtilisateur';

    /** Colonne du mot de passe utilisee par Auth::attempt(). */
    protected $authPasswordName = 'motDePasse';

    /** Pas de "se souvenir de moi" : authentification par jeton. */
    protected $rememberTokenName = '';

    protected $fillable = [
        'nomPrenom',
        'login',
        'motDePasse',
        'motDePasseProvisoire',
        'role',
        'actif',
        'idSociete',
    ];

    protected $hidden = [
        'motDePasse',
    ];

    protected $attributes = [
        'actif' => true,
        'motDePasseProvisoire' => false,
    ];

    protected function casts(): array
    {
        return [
            'motDePasse' => 'hashed',
            'role' => RoleUtilisateur::class,
            'actif' => 'boolean',
            'motDePasseProvisoire' => 'boolean',
        ];
    }

    public function societe(): BelongsTo
    {
        return $this->belongsTo(Societe::class, 'idSociete', 'idSociete');
    }

    public function aLeRole(RoleUtilisateur ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }
}

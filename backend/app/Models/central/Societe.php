<?php

namespace App\Models\central;

use App\Enums\StatutSociete;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\TenantRun;
use Stancl\Tenancy\Database\TenantCollection;
use Stancl\Tenancy\Events;

/**
 * Societe = un hotel abonne a la plateforme.
 *
 * C'est le "tenant" de stancl/tenancy :
 * - a sa creation, sa base MySQL est creee et les migrations "hotel" y sont lancees
 *   (voir App\Providers\TenancyServiceProvider) ;
 * - le nom de cette base est stocke dans nomBase (genere automatiquement s'il est vide :
 *   TENANCY_DB_PREFIX + idSociete, ex. gestionhotel_hotel_1).
 *
 * @property int $idSociete
 * @property string $designation
 * @property string|null $nomBase
 * @property StatutSociete $statut
 */
class Societe extends ModeleCentral implements TenantWithDatabase
{
    use HasDatabase, TenantRun;

    /** Dossier du logo dans les fichiers de l'hotel (disque "local" de l'hotel : storage/hotel_<id>/app/logo). */
    public const DOSSIER_LOGO = 'logo';

    protected $table = 'societe';

    protected $primaryKey = 'idSociete';

    protected $fillable = [
        'designation',
        'telephone',
        'email',
        'adresse',
        'logo',
        'entete',
        'nomBase',
        'dateInscription',
        'statut',
    ];

    protected $attributes = [
        'statut' => 'ACTIVE',
    ];

    /**
     * Evenements du package : declenchent la creation de la base a l'inscription.
     */
    protected $dispatchesEvents = [
        'saving' => Events\SavingTenant::class,
        'saved' => Events\TenantSaved::class,
        'creating' => Events\CreatingTenant::class,
        'created' => Events\TenantCreated::class,
        'updating' => Events\UpdatingTenant::class,
        'updated' => Events\TenantUpdated::class,
        'deleting' => Events\DeletingTenant::class,
        'deleted' => Events\TenantDeleted::class,
    ];

    protected function casts(): array
    {
        return [
            'dateInscription' => 'date',
            'statut' => StatutSociete::class,
        ];
    }

    // ---------------------------------------------------------------
    // Contrat "Tenant" de stancl/tenancy
    // ---------------------------------------------------------------

    public function getTenantKeyName(): string
    {
        return 'idSociete';
    }

    public function getTenantKey()
    {
        return $this->getAttribute($this->getTenantKeyName());
    }

    public static function internalPrefix(): string
    {
        return 'tenancy_';
    }

    /**
     * Le package lit ses "cles internes" ; seule db_name est utilisee : elle correspond a nomBase.
     */
    public function getInternal(string $key)
    {
        return $key === 'db_name' ? $this->nomBase : null;
    }

    public function setInternal(string $key, $value)
    {
        if ($key === 'db_name') {
            $this->nomBase = $value;
        }

        return $this;
    }

    public function newCollection(array $models = []): TenantCollection
    {
        return new TenantCollection($models);
    }

    // ---------------------------------------------------------------
    // Relations
    // ---------------------------------------------------------------

    public function utilisateurs(): HasMany
    {
        return $this->hasMany(Utilisateur::class, 'idSociete', 'idSociete');
    }

    public function abonnements(): HasMany
    {
        return $this->hasMany(Abonnement::class, 'idSociete', 'idSociete');
    }

    public function dernierAbonnement(): HasOne
    {
        return $this->hasOne(Abonnement::class, 'idSociete', 'idSociete')->latestOfMany('dateFin');
    }

    // ---------------------------------------------------------------
    // Regles metier
    // ---------------------------------------------------------------

    public function estActive(): bool
    {
        return $this->statut === StatutSociete::ACTIVE;
    }
}

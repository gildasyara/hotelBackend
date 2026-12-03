# Gestion Hôtel — logiciel de gestion hôtelière en SaaS

Plusieurs hôtels utilisent la même application en ligne, par abonnement.
Chaque hôtel dispose de **sa propre base de données** : ses données sont physiquement isolées
de celles des autres, et peuvent être sauvegardées ou restaurées sans toucher aux autres hôtels.

| Partie | Technologie |
|---|---|
| Backend | Laravel 13 (API REST uniquement), Laravel Sanctum (jetons Bearer) |
| Multi-base | stancl/tenancy 3 (mode multi-database) |
| Frontend | Angular 21 (composants standalone, routing, SCSS) |
| Base de données | MySQL 8 |

---

## 1. Installation

### Prérequis

| Outil | Version | Vérifier avec |
|---|---|---|
| PHP | ≥ 8.3 | `php -v` |
| Composer | 2.x | `composer --version` |
| Node.js | 20.19+, 22.12+ ou 24+ | `node -v` |
| MySQL | 8.x, démarré | `mysql --version` |
| Git | — | `git --version` |

**Extensions PHP** à activer dans `php.ini` (retirer le `;` devant la ligne) :

- `pdo_mysql`, `mbstring`, `openssl` : **obligatoires**. `composer install` refuse de s'exécuter sans elles.
- `intl`, `zip`, `gd`, `sodium`, `fileinfo` : recommandées. L'installateur signale celles qui manquent.

**Utilisateur MySQL** : il doit avoir le droit **CREATE**, car une base est créée à chaque
inscription d'hôtel. En développement, `root` convient.

### Backend : une seule commande

```bash
cd backend
composer setup
```

`composer setup` installe les dépendances, puis lance l'installateur
`php artisan gestionhotel:installer`, qui :

1. vérifie PHP et ses extensions ;
2. crée `.env` à partir de `.env.example` et génère la clé de l'application ;
3. teste la connexion à MySQL. **S'il manque les identifiants, il les demande** et les
   enregistre dans `.env` ;
4. crée la base centrale `gestionhotel_central` si elle n'existe pas ;
5. lance les migrations centrales et enregistre les formules d'abonnement ;
6. met à jour les bases des hôtels déjà inscrits.

Ensuite :

```bash
php artisan serve               # http://localhost:8000
```

> Le fichier `.env` contient les identifiants MySQL : il n'est **jamais** versionné.
> Seul `.env.example` (sans mot de passe) est dans Git.

Si les questions interactives ne s'affichent pas (certains terminaux Windows), renseignez
`DB_USERNAME` et `DB_PASSWORD` dans `backend/.env`, puis lancez directement
`php artisan gestionhotel:installer`.

### Frontend

```bash
cd frontend
npm ci                          # installe exactement les versions de package-lock.json
npm start                       # http://localhost:4200
```

La page d'accueil appelle `GET /api/ping` et affiche « API connectée » si le backend répond.

### Après chaque `git pull`

```bash
cd backend
composer install
php artisan gestionhotel:installer   # applique les nouvelles migrations (centrale + tous les hôtels)
cd ../frontend
npm ci
```

L'installateur peut être relancé autant de fois que nécessaire : il ne supprime jamais rien.

### Tests

```bash
cd backend  && php artisan test
cd frontend && npm test -- --watch=false
```

Les tests backend vérifient notamment que **toutes les migrations** (centrales et hôtel)
s'exécutent et s'annulent sans erreur, et que les noms de tables sont en minuscules.
Lancez-les avant chaque commit qui touche une migration.

### En cas de problème

| Message | Cause, puis solution |
|---|---|
| `requires ext-pdo_mysql` (composer) | Extension désactivée : l'activer dans `php.ini` |
| `Access denied for user` | Mauvais identifiants : relancer l'installateur, ou corriger `backend/.env` |
| `Connection refused` / `No connection could be made` | MySQL n'est pas démarré : lancer le service `MySQL80` (Windows) |
| `Impossible de creer la base` | L'utilisateur MySQL n'a pas le droit CREATE |
| `Unsupported engine` (npm) | Version de Node.js trop ancienne |

### Règles pour l'équipe : migrations

- **Ne jamais modifier une migration déjà poussée sur `develop`.** Créez une nouvelle migration
  qui modifie la table. Les collègues, et les bases des hôtels déjà créées, ne rejoueraient pas
  une migration modifiée.
- Une table **centrale** va dans `database/migrations/`. Une table **d'hôtel** va dans
  `database/migrations/hotel/`.
- Créer une migration d'hôtel :
  `php artisan make:migration create_xxx_table --path=database/migrations/hotel`

---

## 2. Architecture

```
GestionHotel/
├── backend/                     API Laravel
│   ├── app/
│   │   ├── Enums/               Enums PHP (EtatChambre, ModePaiement...)
│   │   ├── Http/Middleware/     InitialiserHotel (bascule sur la base de l'hôtel)
│   │   ├── Models/
│   │   │   ├── central/         Modèles de la base centrale
│   │   │   └── hotel/           Modèles de la base de chaque hôtel
│   │   └── Providers/           TenancyServiceProvider (création des bases)
│   ├── config/tenancy.php       Configuration multi-base
│   ├── database/
│   │   ├── migrations/          Migrations de la base CENTRALE
│   │   ├── migrations/hotel/    Migrations des bases HÔTEL
│   │   └── seeders/             FormuleSeeder (central), HotelSeeder (hôtel)
│   └── routes/api.php           Routes de l'API
└── frontend/                    Application Angular
    └── src/app/
        ├── core/                Services uniques (API, jeton), intercepteurs, guards, modèles/enums
        ├── shared/              Composants, pipes, directives réutilisables
        └── modules/             Un dossier par module fonctionnel (accueil, clients, réservations...)
```

### Deux niveaux de base de données

| Base | Nom | Contenu |
|---|---|---|
| **Centrale** (une seule) | `gestionhotel_central` | `societe`, `utilisateur`, `formule`, `abonnement`, `paiementabonnement`, jetons Sanctum |
| **Hôtel** (une par société) | `gestionhotel_hotel_<idSociete>` | `categoriechambre`, `chambre`, `client`, `reservation`, `occupation` |

Le nom de la base d'un hôtel est stocké dans `societe.nomBase`.
Le préfixe se règle avec `TENANCY_DB_PREFIX` dans `.env`.

### Inscription d'un hôtel

```php
Societe::create([...]);
```

déclenche automatiquement, dans `TenancyServiceProvider` :

1. la création de la base `gestionhotel_hotel_<idSociete>` ;
2. l'exécution des migrations de `database/migrations/hotel`.

> **Supprimer une Société ne supprime PAS sa base**, par sécurité. La suppression d'une base
> d'hôtel est irréversible : ce sera une action explicite, précédée d'une sauvegarde (module M8).

### Connexion et bascule sur la base de l'hôtel

```
Angular ──(Authorization: Bearer <jeton>)──▶ API
   1. auth:sanctum  → jeton vérifié dans la base CENTRALE → Utilisateur
   2. hotel         → Utilisateur → Societe (actif ? active ?) → tenancy()->initialize()
   3. contrôleur    → les modèles "hotel" lisent/écrivent dans la base de CET hôtel
```

Routes métier d'un hôtel :

```php
Route::middleware(['auth:sanctum', 'hotel'])->group(function () {
    // ...
});
```

Garde-fous :

- les modèles `App\Models\central\*` utilisent **toujours** la connexion centrale ;
- les modèles `App\Models\hotel\*` utilisent **toujours** la connexion `tenant` : utilisés
  sans hôtel initialisé, ils lèvent une erreur au lieu d'écrire dans la base centrale.

Pour travailler sur un hôtel en dehors d'une requête HTTP (commande, tinker, job) :

```php
$societe->run(function () {
    Chambre::create([...]);
});
```

### Commandes utiles (multi-base)

| Commande | Effet |
|---|---|
| `php artisan migrate` | Migrations de la base centrale |
| `php artisan tenants:migrate` | Migrations hôtel sur **toutes** les bases d'hôtel |
| `php artisan tenants:migrate --tenants=3` | Migrations hôtel sur l'hôtel `idSociete = 3` |
| `php artisan tenants:seed` | Lance `HotelSeeder` sur les bases d'hôtel |
| `php artisan tenants:list` | Liste les hôtels et leur base |

### Pourquoi stancl/tenancy ?

- Il gère directement le mode **une base par client** : création de la base, migrations dédiées
  et bascule de connexion.
- Il isole aussi les fichiers (`storage/hotel_<id>`) et les jobs en file d'attente.
- Il est maintenu et compatible avec Laravel 13 (v3.10).

Adaptations faites pour ce projet :

- le *tenant* est notre modèle `Societe` (clé `idSociete`, base `nomBase`), et non la table `tenants` du package ;
- l'hôtel n'est **pas** identifié par le nom de domaine : il est déduit de l'utilisateur connecté.
  Tous les hôtels partagent donc la même URL.

### Points à revoir plus tard

- **Cache** : le cache n'est pas encore isolé par hôtel (`CacheTenancyBootstrapper` nécessite
  Redis). Il faudra préfixer les clés par hôtel, ou passer à Redis en production (M8).
- **Jetons** : authentification par jeton Bearer stocké côté navigateur. Les cookies de session
  Sanctum (SPA) restent possibles si le frontend et l'API sont servis sur le même domaine.

---

## 3. Nomenclature

| Élément | Convention | Exemple |
|---|---|---|
| Classes, interfaces, enums | PascalCase, **singulier** | `Client`, `Reservation`, `EtatChambre` |
| Variables, attributs, méthodes | camelCase | `nomPrenom`, `calculerMontantTotal()` |
| Constantes | MAJUSCULES_AVEC_UNDERSCORE | `DUREE_ESSAI_JOURS` |
| Valeurs d'enum | MAJUSCULES | `ModePaiement::ESPECES` |
| Dossiers / packages | minuscules | `app/Models/central`, `src/app/modules` |
| Tables | nom de la classe **en minuscules** | `categoriechambre`, `paiementabonnement` |
| Colonnes | camelCase | `dateArrivee`, `nombreNuitees` |
| Clés primaires | `id` + NomClasse | `idChambre`, `idCategorieChambre` |
| Clés étrangères | même nom que la clé primaire référencée | `chambre.idCategorieChambre` |
| Dates de suivi | camelCase | `dateCreation`, `dateModification` |

Remarques :

- **Tables en minuscules** : MySQL sous Windows convertit les noms de tables en minuscules, mais
  pas MySQL sous Linux. Écrire les noms en minuscules garantit qu'une base sauvegardée sur un
  système se restaure à l'identique sur l'autre. Les colonnes restent en camelCase, car MySQL les
  traite sans tenir compte de la casse sur tous les systèmes.
- **Exceptions imposées par les outils**, gardées telles quelles : les namespaces Laravel
  (`App\Models`, `App\Http\Controllers`, `App\Enums`...), les tables techniques de Laravel et
  Sanctum (`migrations`, `jobs`, `cache`, `personal_access_tokens`) et leurs colonnes.
- **Enums** : stockés en base sous forme de texte (`'ESPECES'`). Chaque enum PHP fournit
  `libelle()` (texte affiché) et `valeurs()` (pour la validation). Leurs équivalents TypeScript
  sont dans `frontend/src/app/core/models/enums.ts` et doivent rester identiques.
- **Montants** : `DECIMAL(12,2)`, en FCFA.

---

## 4. Modules

| Module | Contenu | État |
|---|---|---|
| M0 | Socle technique | ✅ |
| M1 | Inscription d'un hôtel, authentification, utilisateurs et rôles | |
| M2 | Paramétrage de l'hôtel (infos, catégories, chambres) | |
| M3 | Clients | |
| M4 | Réservations | |
| M5 | Occupations (check-in, check-out, facture, fiche de police) | |
| M6 | Tableau de bord et états | |
| M7 | Abonnements SaaS (formules, paiements, blocage si expiré) | |
| M8 | Sauvegarde/restauration par hôtel, mise en production | |

### Branches Git

- `main` : versions livrées, stables
- `develop` : intégration du travail en cours. Chaque module se développe sur une branche
  `feature/mX-...` créée depuis `develop`.

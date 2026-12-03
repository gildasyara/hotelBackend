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

- PHP ≥ 8.3 avec les extensions `pdo_mysql`, `mbstring`, `openssl`, `intl`, `zip`, `gd`, `sodium`, `fileinfo`
- Composer 2
- Node.js ≥ 20 et npm
- Angular CLI (`npm install -g @angular/cli`)
- MySQL 8 : l'utilisateur MySQL doit avoir le droit **CREATE DATABASE**
  (une base est créée à chaque inscription d'hôtel)
- Git

### Backend

```bash
cd backend
composer install
cp .env.example .env            # puis renseigner DB_USERNAME / DB_PASSWORD
php artisan key:generate
```

Créer la base centrale (une seule fois) :

```sql
CREATE DATABASE gestionhotel_central CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Puis lancer les migrations centrales et le seeder des formules :

```bash
php artisan migrate --seed
php artisan serve               # http://localhost:8000
```

> Le fichier `.env` contient les identifiants MySQL : il n'est **jamais** versionné.
> Seul `.env.example` (sans mot de passe) est dans Git.

### Frontend

```bash
cd frontend
npm install
ng serve                        # http://localhost:4200
```

La page d'accueil appelle `GET /api/ping` et indique si l'API répond (test du CORS).

### Tests

```bash
cd backend  && php artisan test
cd frontend && ng test --watch=false
```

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

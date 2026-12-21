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

**Documentation :**
[guide d'utilisation](documentation/guide-utilisation.md) ·
[installation en production](documentation/installation-production.md) (serveur Ubuntu, Nginx, HTTPS, sauvegardes).

---

## 1. Installation

### Prérequis

| Outil | Version | Vérifier avec |
|---|---|---|
| PHP | ≥ 8.4 | `php -v` |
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
3. teste la connexion à MySQL avec les identifiants de `.env` (voir l'encadré ci-dessous) ;
4. crée la base centrale `gestionhotel_central` si elle n'existe pas ;
5. lance les migrations centrales et enregistre les formules d'abonnement ;
6. met à jour les bases des hôtels déjà inscrits ;
7. offre une période d'essai aux hôtels qui n'ont pas encore d'abonnement.

> **Identifiants MySQL.** Si votre compte MySQL a un mot de passe, `composer setup` s'arrête à
> l'étape « Connexion a MySQL » : lancée par Composer, la commande ne peut pas poser de questions.
> Deux solutions :
>
> - ouvrir `backend/.env`, renseigner `DB_USERNAME` et `DB_PASSWORD="votre_mot_de_passe"`, puis lancer
>   `php artisan gestionhotel:installer` ;
> - ou lancer directement `php artisan gestionhotel:installer` : il demande l'utilisateur, puis le mot
>   de passe (la saisie reste invisible, c'est normal). Chaque saisie est testée ; `.env` n'est modifié
>   qu'une fois la connexion réussie. Trois essais au plus.
>
> Les autres réglages de `.env` (`DB_HOST=127.0.0.1`, `DB_PORT=3306`, noms des bases) conviennent en général tels quels.

Ensuite :

```bash
php artisan serve               # http://localhost:8000
```

> Le fichier `.env` contient les identifiants MySQL : il n'est **jamais** versionné.
> Seul `.env.example` (sans mot de passe) est dans Git.

Pour accéder à l'espace administrateur de la plateforme, à l'adresse
http://localhost:4200/admin/connexion (aucun lien n'y mène depuis la page de connexion des hôtels), créez d'abord
un compte administrateur ; le mot de passe est saisi dans le terminal, jamais dans un fichier :

```bash
php artisan gestionhotel:admin
```

### Frontend

```bash
cd frontend
npm ci                          # installe exactement les versions de package-lock.json
npm start                       # http://localhost:4200
```

Le backend (`php artisan serve`) doit tourner **en même temps**, dans un autre terminal.

En développement, Angular appelle l'API sur sa propre adresse (`http://localhost:4200/api/...`), et
`ng serve` transmet ces appels au backend `http://127.0.0.1:8000` (fichier `proxy.conf.json`).
Cela évite deux problèmes : les blocages CORS, et le cas de Windows où `localhost` désigne
l'adresse IPv6 `::1`, sur laquelle `php artisan serve` n'écoute pas. En production, l'API est
servie sous `/api` sur le même domaine.

### Tester après un clone

Marche à suivre pour vérifier, depuis un clone neuf, que tout fonctionne comme chez un nouvel utilisateur.

**1. Une base à part, si une autre installation utilise déjà le même MySQL.** Avant de lancer
l'installateur, changez ces deux lignes dans `backend/.env` :

```
DB_DATABASE=essai_central
TENANCY_DB_PREFIX=essai_hotel_
```

Sinon, le clone partagerait les données de l'autre installation et la modifierait. Les deux lignes
vont ensemble : les bases des hôtels s'appellent `<préfixe><numéro>` (par exemple
`gestionhotel_hotel_1`) ; sans préfixe différent, le premier hôtel du clone tomberait sur la base d'un
hôtel de l'autre installation. Sur un MySQL utilisé uniquement par ce clone, gardez les valeurs de
`.env.example`.

**2. Installer et lancer**, dans deux terminaux :

```bash
# terminal 1
cd backend
composer setup                       # ou php artisan gestionhotel:installer (voir l'encadré « Identifiants MySQL »)
php artisan gestionhotel:admin       # une seule fois : compte de l'administrateur de la plateforme
php artisan serve

# terminal 2
cd frontend
npm ci
npm start
```

**3. Parcours de test** dans le navigateur :

| Étape | Adresse | Résultat attendu |
|---|---|---|
| Connexion administrateur | http://localhost:4200/admin/connexion | Liste des hôtels, vide sur une base neuve |
| Inscription d'un hôtel | http://localhost:4200/inscription | L'hôtel est créé, le gérant est connecté |
| Paramétrage de l'hôtel | Menu de l'hôtel | Catégories, chambres, puis un client, une réservation et un séjour |
| Suivi par l'administrateur | http://localhost:4200/admin (actualiser) | L'hôtel apparaît, en période d'essai de 30 jours |
| Paiement en ligne (mode essai) | Menu de l'hôtel, **Abonnement**, **Payer en ligne** | Un code autre que 123456 est refusé ; avec 123456, le paiement est accepté et l'abonnement prolongé |
| Fiche de l'hôtel | Clic sur l'hôtel dans la liste | Le paiement en ligne apparaît (« Payé en ligne » et « Paiements en ligne ») ; enregistrer un paiement, puis « Sauvegarder maintenant » |
| Formules | http://localhost:4200/admin/formules | Modifier un prix : il est proposé au paiement suivant, les anciens paiements ne changent pas |
| Connexion d'un hôtel | http://localhost:4200/connexion | Réservée aux gérants et employés ; un identifiant administrateur y est refusé |

Le guide détaillé des écrans est dans [documentation/guide-utilisation.md](documentation/guide-utilisation.md).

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
| `Access denied for user` | Mauvais identifiants : corriger `DB_USERNAME` / `DB_PASSWORD` dans `backend/.env`, ou lancer `php artisan gestionhotel:installer` directement (3 essais) |
| `Connection refused` / `No connection could be made` | MySQL n'est pas démarré : lancer le service `MySQL80` (Windows) |
| `Impossible de creer la base` | L'utilisateur MySQL n'a pas le droit CREATE |
| `Unsupported engine` (npm) | Version de Node.js trop ancienne |
| « Le serveur est injoignable » dans l'application | Le backend n'est pas lancé (`php artisan serve` dans un terminal séparé), ou le frontend a été démarré autrement que par `npm start` / `ng serve`, qui utilisent le proxy `proxy.conf.json` |
| `Vitest failed to find the runner` (tests Angular, Windows) | Le terminal est ouvert sur `d:\...` au lieu de `D:\...` : lancer les tests depuis le chemin avec la lettre du lecteur en **majuscule** (`cd D:\GestionHotel\frontend`) |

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
│   │   ├── Console/Commands/    gestionhotel:installer
│   │   ├── Enums/               Enums PHP (EtatChambre, ModePaiement...)
│   │   ├── Http/
│   │   │   ├── Controllers/     Contrôleurs de l'API (un par ressource)
│   │   │   ├── Middleware/      InitialiserHotel (bascule de base), VerifierRole (rôles)
│   │   │   ├── Requests/        Validation des données reçues (FormRequest)
│   │   │   └── Resources/       Forme des réponses JSON (champs exposés)
│   │   ├── Models/
│   │   │   ├── central/         Modèles de la base centrale
│   │   │   └── hotel/           Modèles de la base de chaque hôtel
│   │   ├── Providers/           TenancyServiceProvider (création des bases)
│   │   └── Services/            Logique métier (InscriptionService...)
│   ├── lang/fr/                 Messages de validation en français
│   ├── config/tenancy.php       Configuration multi-base
│   ├── database/
│   │   ├── migrations/          Migrations de la base CENTRALE
│   │   ├── migrations/hotel/    Migrations des bases HÔTEL
│   │   └── seeders/             FormuleSeeder (central), HotelSeeder (hôtel)
│   └── routes/api.php           Routes de l'API
└── frontend/                    Application Angular (Angular Material)
    └── src/app/
        ├── core/
        │   ├── guards/          connecteGuard, visiteurGuard, roleGuard
        │   ├── interceptors/    jeton (Bearer) puis erreurs (401, 403, 500...)
        │   ├── layout/          Mise en page : barre du haut + menu latéral (MENU)
        │   ├── models/          Interfaces et enums TypeScript (miroir de l'API)
        │   └── services/        ApiService, AuthentificationService, NotificationService
        ├── shared/
        │   └── formulaire/      Règles et messages d'erreur communs aux formulaires
        └── modules/             Un dossier par module : authentification, accueil, utilisateur, compte...
```

### Ajouter une page dans un module (frontend)

1. Créer le composant dans `modules/<module>/`.
2. Déclarer la route dans `app.routes.ts`, dans les `children` de la mise en page, avec
   `canActivate: [roleGuard]` et `data: { roles: [...] }` si elle est réservée à certains rôles.
3. Ajouter l'entrée du menu dans `MENU` (`core/layout/mise-en-page/mise-en-page.ts`).
4. Utiliser les mêmes rôles que la route de l'API (`role:...` dans `routes/api.php`).

### Authentification et rôles (module M1)

#### API

| Méthode et adresse | Accès | Rôle |
|---|---|---|
| `POST /api/inscription` | public (5 par heure et par IP) | Crée l'hôtel, sa base et le gérant ; renvoie un jeton |
| `POST /api/connexion` | public (5 essais par minute) | Envoi `{ login, motDePasse }`, réponse `{ jeton, expiration, utilisateur, hotel }` |
| `POST /api/deconnexion` | connecté | Révoque le jeton courant |
| `GET /api/moi` | connecté | Utilisateur et hôtel courants |
| `PUT /api/moi/mot-de-passe` | connecté | Change son mot de passe et ferme ses autres sessions |
| `GET/POST /api/utilisateurs` | gérant | Liste / crée les utilisateurs de **son** hôtel |
| `GET/PUT /api/utilisateurs/{id}` | gérant | Consulte / modifie (rôle, activation, réinitialisation du mot de passe) |

- **Jeton** : envoyé dans l'en-tête `Authorization: Bearer <jeton>`. Il est valable 12 h
  (`SANCTUM_EXPIRATION_MINUTES`), et les jetons expirés sont purgés chaque jour (`routes/console.php`).
- **Login** : unique sur toute la plateforme, enregistré en minuscules.
- **Mot de passe** : 8 caractères minimum, avec au moins une lettre et un chiffre (`Password::defaults`).
- **Erreurs** : toujours au format `{ "message": "...", "errors": { "champ": ["..."] } }`, en français.

#### Règles de gestion des utilisateurs

- Un gérant ne voit et ne modifie que les utilisateurs de son hôtel. Ceux d'un autre hôtel
  sont traités comme inexistants (404).
- Il n'y a **pas de suppression** : un utilisateur est désactivé, pour garder l'historique de ce
  qu'il a enregistré.
- Désactiver un compte ou réinitialiser son mot de passe **ferme ses sessions ouvertes**.
- **Mot de passe provisoire** (colonne `utilisateur.motDePasseProvisoire`) : un mot de passe fixé par
  quelqu'un d'autre (compte créé ou mot de passe réinitialisé par le gérant, réinitialisation par
  l'administrateur) l'est toujours. Tant qu'il l'est, l'API refuse tout (403) sauf `/api/moi` et
  `/api/moi/mot-de-passe`, et le frontend n'ouvre que **Mon compte**. Le gérant qui change son propre mot
  de passe, et l'inscription, ne donnent pas de mot de passe provisoire.
- Un gérant ne peut ni se désactiver, ni changer son propre rôle, et l'hôtel garde toujours
  **au moins un gérant actif**.

#### Protéger une route par rôle

```php
// backend : routes/api.php
Route::middleware(['auth:sanctum', 'hotel', 'role:GERANT,COMPTABLE'])->group(...);
```

```ts
// frontend : app.routes.ts
{ path: 'etats', canActivate: [roleGuard], data: { roles: [RoleUtilisateur.GERANT, RoleUtilisateur.COMPTABLE] }, ... }
```

La protection côté Angular ne sert qu'au confort d'affichage : **la sécurité est assurée par l'API**.

### Paramétrage de l'hôtel (module M2)

#### API

| Méthode et adresse | Accès | Rôle |
|---|---|---|
| `GET /api/hotel` | connecté | Informations de l'hôtel (`possedeLogo` indique s'il a un logo) |
| `PUT /api/hotel` | gérant | Modifie désignation, téléphone, e-mail, adresse, en-tête des documents |
| `GET /api/hotel/logo` | connecté | Image du logo (404 s'il n'y en a pas) |
| `POST /api/hotel/logo` | gérant | Envoie le logo (multipart, champ `logo` : PNG, JPG ou WEBP, 2 Mo max) |
| `DELETE /api/hotel/logo` | gérant | Supprime le logo |
| `GET /api/categories` | connecté | Catégories, avec leur nombre de chambres |
| `POST /api/categories`, `PUT/DELETE /api/categories/{id}` | gérant | Crée, renomme, supprime une catégorie |
| `GET /api/chambres?idCategorieChambre=&etat=` | connecté | Chambres, triées par numéro, filtrables |
| `GET /api/chambres/{id}` | connecté | Une chambre |
| `POST /api/chambres`, `PUT/DELETE /api/chambres/{id}` | gérant | Crée, modifie, supprime une chambre |
| `PATCH /api/chambres/{id}/etat` | gérant, réceptionniste | `{ etat }` : `LIBRE`, `A_NETTOYER` ou `EN_MAINTENANCE` |

#### Règles

- Le numéro d'une chambre et le nom d'une catégorie sont uniques **dans un hôtel**. Deux hôtels
  peuvent avoir chacun une chambre 101 : elles sont dans deux bases différentes.
- Une catégorie utilisée par des chambres ne peut pas être supprimée (409).
- Une chambre occupée, ou qui a déjà des réservations ou des séjours, ne peut pas être supprimée (409) :
  on la passe « En maintenance ».
- **L'état « Occupée » ne se choisit jamais à la main.** Il sera posé à l'arrivée du client et retiré
  à son départ (M5). Le `PUT` d'une chambre ne modifie pas son état.
- Le **logo** est un fichier privé de l'hôtel, rangé dans `storage/hotel_<idSociete>/app/logo/`.
  Il n'est pas publié sur le web : Angular le télécharge avec le jeton et l'affiche localement.
  Ces dossiers ne sont jamais versionnés.
- Le comptable consulte les chambres sans rien modifier.

### Clients (module M3)

#### API

| Méthode et adresse | Accès | Rôle |
|---|---|---|
| `GET /api/clients?recherche=&page=&parPage=` | connecté | Clients triés par nom, 25 par page (100 max) ; recherche sur le nom, le téléphone et le numéro de pièce |
| `GET /api/clients/{id}` | connecté | Une fiche, avec `nombreReservations` et `nombreOccupations` |
| `POST /api/clients`, `PUT /api/clients/{id}` | gérant, réceptionniste | Crée ou modifie une fiche |
| `DELETE /api/clients/{id}` | gérant | Supprime un client **sans** réservation ni séjour (409 sinon) |

La liste paginée a la forme `{ data: [...], meta: { current_page, per_page, total, last_page } }`.

#### Règles

- **Obligatoires** : nom et prénom, type et numéro de pièce (exigés par la fiche de police).
  Le reste est facultatif.
- Le numéro de pièce est enregistré **en majuscules et sans espaces** : « b 1234 » et « B1234 »
  sont la même pièce.
- Une pièce (type + numéro) n'appartient qu'à **un seul client** de l'hôtel. La validation l'explique,
  et un index unique en base (`client_piece_unique`) le garantit.
- Dates contrôlées : naissance dans le passé, délivrance ni dans le futur ni avant la naissance.

### Réservations (module M4)

#### API

| Méthode et adresse | Accès | Rôle |
|---|---|---|
| `GET /api/reservations?recherche=&statut=&du=&au=&page=&parPage=` | connecté | Réservations, arrivée la plus lointaine d'abord, 25 par page ; recherche sur le numéro, le client et la chambre ; `du`/`au` : séjours qui touchent la période |
| `GET /api/reservations/planning?du=&au=` | connecté | Réservations non annulées de la période (62 jours max), sans pagination |
| `GET /api/reservations/chambres-disponibles?dateArriveePrevue=&dateDepartPrevue=&nombrePersonnes=&idReservation=` | connecté | Chambres libres et assez grandes sur la période |
| `GET /api/reservations/{id}` | connecté | Une réservation, avec son client et sa chambre |
| `POST /api/reservations`, `PUT /api/reservations/{id}` | gérant, réceptionniste | Crée ou modifie (en attente ou confirmée seulement) |
| `PATCH /api/reservations/{id}/confirmer` | gérant, réceptionniste | Passe de En attente à Confirmée |
| `PATCH /api/reservations/{id}/annuler` | gérant, réceptionniste | Passe de En attente ou Confirmée à Annulée |

#### Règles

- Une réservation couvre les **nuits** de l'arrivée (incluse) au départ (exclu) : un client peut
  arriver le jour où le précédent part.
- Une chambre ne peut pas être réservée deux fois sur les mêmes nuits, ni pendant un séjour en cours.
  La chambre est verrouillée pendant l'enregistrement (deux réceptionnistes en même temps).
- Nombre de personnes ≤ capacité de la chambre ; arrivée pas dans le passé ; 365 nuitées au plus.
- **Calculs faits par l'API** : nuitées, montant total = nuitées × prix, reste = total − avance.
  Le prix reprend celui de la chambre et **peut être remisé**. L'avance est facultative, ne dépasse
  pas le total, et demande alors un mode de paiement.
- Numéro attribué automatiquement : `RES-2026-00001`, recommençant à 1 chaque année.
- Une réservation n'est **jamais supprimée** : annulée, elle reste dans l'historique (avance
  comprise) et libère la chambre. Le statut « Convertie » sera posé à l'arrivée du client (M5).

### Séjours (module M5)

#### API

| Méthode et adresse | Accès | Rôle |
|---|---|---|
| `GET /api/occupations?statut=EN_COURS\|TERMINE&recherche=&du=&au=&page=&parPage=` | connecté | Séjours (en cours : départs les plus proches d'abord) ; recherche sur le numéro, le client et la chambre |
| `GET /api/occupations/{id}` | connecté | Un séjour, avec ses versements et `auDepart` (ce que coûte un départ aujourd'hui) |
| `GET /api/occupations/{id}/facture`, `.../fiche-police` | connecté | Documents PDF, avec l'en-tête et le logo de l'hôtel (facture « provisoire » tant que le client est là) |
| `POST /api/occupations` | gérant, réceptionniste | Arrivée : avec `idReservation` (la réservation passe à « Convertie ») ou avec `idClient` |
| `PUT /api/occupations/{id}` | gérant, réceptionniste | Prolonger, changer le prix ou les informations de la fiche de police |
| `POST /api/occupations/{id}/paiements` | gérant, réceptionniste | Versement `{ montant, modePaiement }` |
| `DELETE /api/occupations/{id}/paiements/{idPaiement}` | gérant | Supprime un versement saisi par erreur (séjour en cours) |
| `POST /api/occupations/{id}/depart` | gérant, réceptionniste | Départ, avec le solde `{ montant, modePaiement }` si besoin |
| `GET /api/reservations?aArriver=1` | connecté | Réservations dont le client peut arriver aujourd'hui |

#### Règles

- À l'arrivée, la chambre doit être **Libre** et ne pas être réservée par un autre client sur la durée
  prévue ; elle passe à **Occupée**. Date et heure d'arrivée : celles du serveur.
- Avec une réservation : client, chambre, prix et durée restante sont repris ; l'**avance** devient
  le premier versement. Arrivée possible de la date prévue à la veille du départ prévu.
- Versements : historique dans `paiementoccupation` ; `occupation.montantVerse` en est la somme.
  Un versement ne dépasse pas le reste à payer sur la durée prévue (prolonger d'abord).
- Au départ, on facture les **nuits réellement passées** (au moins une). Le client ne part pas avec un
  solde impayé. S'il a payé plus de nuits qu'il n'en a passé, le trop-perçu est rendu (versement négatif).
  La chambre passe à **À nettoyer**.
- Numéro attribué automatiquement : `SEJ-2026-00001`.
- PDF générés par le serveur avec `barryvdh/laravel-dompdf` (vues dans `resources/views/pdf`).

### Tableau de bord et états (module M6)

#### API

| Méthode et adresse | Accès | Rôle |
|---|---|---|
| `GET /api/tableau-de-bord` | connecté | Chambres par état et taux d'occupation, activité du jour, arrivées attendues, départs prévus ; `recettes` (aujourd'hui, mois en cours, reste à encaisser) pour le gérant et le comptable, `null` sinon |
| `GET /api/etats/recettes?du=&au=&format=` | gérant, comptable | Argent encaissé sur la période, par mode de paiement et par jour, puis le détail |
| `GET /api/etats/sejours?du=&au=&format=` | gérant, comptable | Séjours présents à un moment de la période, avec versé et reste dû |
| `GET /api/etats/clients-presents?date=&format=` | connecté | Registre des clients présents la nuit choisie (aujourd'hui par défaut) |

Sans `format`, l'état est renvoyé en JSON (affiché à l'écran) ; `format=pdf` l'imprime,
`format=xlsx` l'exporte en classeur Excel (bibliothèque `openspout/openspout`).

#### Règles

- **Recettes = argent encaissé**, à la date de l'encaissement : versements des séjours (remboursements
  du trop-perçu en négatif) et avances des réservations pas encore converties (y compris annulées).
  L'avance d'une réservation convertie est déjà un versement du séjour : elle n'est pas comptée deux fois.
- Taux d'occupation : chambres occupées / chambres hors maintenance.
- Un état couvre au plus 366 jours ; le registre des clients présents n'accepte pas de date future.
- Pas de graphiques : chiffres et tableaux.
- Les trois formats (écran, PDF, Excel) sont produits à partir du même objet `App\Etats\Etat`
  (`app/Services/EtatService.php`) : un nouvel état n'a qu'une méthode à écrire.

### Abonnements et administration de la plateforme (module M7)

#### API

| Méthode et adresse | Accès | Rôle |
|---|---|---|
| `GET /api/moi` et `POST /api/connexion` | connecté | Renvoient aussi `abonnement` : état (essai, actif, grâce, expiré), formule, fin des droits, message à afficher |
| `GET /api/abonnement` | gérant | Situation, utilisation des limites, formules, coordonnées pour payer, paiement en ligne (`paiementEnLigne`), historique des paiements |
| `POST /api/abonnement/paiement-en-ligne` | gérant | `{ idFormule, nombreMois, operateur, numeroTelephone, codeOtp }` : paiement Orange Money (Moov Money plus tard) ; possible même en consultation seule ; 5 essais par minute |
| `POST /api/admin/connexion` | public | Connexion de l'administrateur de la plateforme |
| `GET /api/admin/hotels`, `GET /api/admin/hotels/{id}` | administrateur | Hôtels inscrits, situation de leur abonnement, utilisateurs, historique, tentatives de paiement en ligne (`paiementsEnLigne`) |
| `POST /api/admin/hotels/{id}/paiements` | administrateur | Paiement `{ idFormule, nombreMois, montant?, modePaiement, reference? }` : nouvelle période |
| `DELETE /api/admin/hotels/{id}/paiements/{idPaiement}` | administrateur | Annule le dernier paiement (saisie erronée) |
| `POST /api/admin/hotels/{id}/utilisateurs/{idUtilisateur}/reinitialiser-mot-de-passe` | administrateur | Gérant uniquement : génère un mot de passe provisoire, renvoyé une seule fois `{ login, motDePasseProvisoire }` |
| `PATCH /api/admin/hotels/{id}/suspendre`, `.../reactiver` | administrateur | Suspension : plus aucune connexion, sessions fermées |
| `GET /api/admin/formules` | administrateur | Formules, du moins cher au plus cher, avec le nombre d'hôtels qui les utilisent |
| `PUT /api/admin/formules/{id}` | administrateur | `{ prixMensuel, nombreChambresMax (null = illimité), nombreUtilisateursMax }` ; renvoie aussi `hotelsAuDessus` |

#### Règles

- À l'inscription : **30 jours d'essai** avec les limites de la formule **Standard**.
- Formules, valeurs de départ : Basique (15 chambres, 2 utilisateurs, 15 000 F/mois), Standard (50 chambres,
  5 utilisateurs, 35 000 F/mois), Premium (chambres illimitées, 20 utilisateurs, 75 000 F/mois). On ne peut pas
  créer plus de chambres, ni avoir plus d'utilisateurs **actifs** (gérant compris), que la formule en vigueur
  ne le permet.
- **L'administrateur règle le prix et les limites** des formules (écran **Formules**). Il ne les crée ni ne les
  supprime, et leur nom ne change pas (l'essai utilise « Standard »). Un nouveau prix vaut pour les paiements
  suivants : chaque paiement garde son montant. Une limite abaissée ne retire rien : un hôtel qui la dépasse
  déjà ne peut simplement plus rien ajouter ; ces hôtels sont listés après l'enregistrement.
- Le seeder `FormuleSeeder` crée une formule seulement si elle n'existe pas : relancer l'installateur
  n'écrase jamais les réglages de l'administrateur.
- Deux façons de payer : **en ligne** par le gérant (voir ci-dessous), ou hors du logiciel (Orange Money,
  Moov Money, espèces) puis **l'administrateur enregistre le paiement**. Dans les deux cas, la nouvelle
  période commence le lendemain de la fin des droits (aucun jour perdu), ou le jour même si les droits sont
  déjà terminés.
- Après la fin des droits : **7 jours de grâce** (tout fonctionne, avec un avertissement), puis
  **consultation seule** : lecture et impressions possibles, toute modification est refusée (code 402).
- Coordonnées affichées aux hôtels pour payer : `PLATEFORME_NOM`, `PLATEFORME_TELEPHONE`,
  `PLATEFORME_EMAIL` dans `backend/.env`.
- Les administrateurs (table `administrateur`) n'appartiennent à aucun hôtel ; leur session est distincte
  de celle des hôtels. Compte créé par `php artisan gestionhotel:admin`.

#### Paiement en ligne (Orange Money)

Seul Orange Money est proposé pour le moment. Moov Money viendra avec sa documentation : le code de paiement
y est souvent envoyé par Moov après la demande, ce qui demandera une étape de plus. Pour l'ajouter, le mettre
dans `PaiementEnLigneService::OPERATEURS`.

Le gérant paie depuis la page **Abonnement**, avec un code de paiement (OTP) généré sur son téléphone :

1. Il choisit la formule et la durée. Le montant est calculé par le serveur (prix mensuel x nombre de mois),
   jamais repris du navigateur. Une formule trop petite pour l'hôtel (chambres ou utilisateurs actifs) est refusée.
2. Il génère le code sur son téléphone (chez Orange : `*144*4*6*montant#`), puis saisit son numéro et le code.
3. Le serveur crée une transaction `EN_ATTENTE` (table `transactionpaiement`) et transmet le numéro, le code
   et le montant à l'opérateur par la **passerelle**.
4. Paiement accepté : il est enregistré comme un paiement saisi par l'administrateur, et la transaction
   devient `REUSSIE`. Refusé : elle devient `ECHOUEE`, avec le motif. Sans réponse de l'opérateur : elle reste
   `EN_ATTENTE` et le gérant reçoit la référence à donner à la plateforme ; l'administrateur vérifie auprès de
   l'opérateur, puis enregistre le paiement à la main s'il a été reçu.

Protections : le code OTP n'est jamais enregistré ; une transaction en attente de moins de 2 minutes bloque
un second paiement de l'hôtel (double clic, deux onglets) ; 5 essais par minute et par gérant.

**Passerelle** (`backend/app/Services/paiement/`), choisie par `PAIEMENT_PASSERELLE` dans `backend/.env` :

| Valeur | Effet |
|---|---|
| vide | `simulation` en développement, `aucune` en production |
| `simulation` | Essais sans argent réel : code `123456` accepté, `000000` refusé pour solde insuffisant, tout autre code refusé. **Ignorée en production** (`APP_ENV=production`) : personne ne peut prolonger un abonnement avec le code d'essai |
| `aucune` | Paiement en ligne masqué : les hôtels paient hors du logiciel, l'administrateur enregistre |

Pour brancher le vrai opérateur, une fois le compte marchand et l'accès à son API obtenus : écrire une classe
qui implémente `PasserellePaiement` (méthode `payer`, qui envoie la `DemandePaiement` et renvoie un
`ResultatPaiement` accepté ou refusé), l'ajouter dans `AppServiceProvider`, puis mettre ses identifiants
dans `backend/.env`. Le reste (écrans, enregistrement, règles) ne change pas. Les phrases qui expliquent
comment obtenir le code se règlent avec `PAIEMENT_INSTRUCTION_ORANGE` et `PAIEMENT_INSTRUCTION_MOOV`
(`{montant}` est remplacé par le montant).

### Sauvegarde, restauration et mise en production (module M8)

#### API

| Méthode et adresse | Accès | Rôle |
|---|---|---|
| `GET /api/sauvegarde` | gérant | Sauvegarde immédiate de l'hôtel, téléchargée en `.zip` (même en consultation seule) |
| `GET`, `POST /api/admin/hotels/{id}/sauvegardes` | administrateur | Liste des sauvegardes d'un hôtel ; sauvegarde immédiate |
| `GET /api/admin/hotels/{id}/sauvegardes/{nom}` | administrateur | Téléchargement |
| `POST /api/admin/hotels/{id}/sauvegardes/{nom}/restaurer` | administrateur | Restauration ; corps `{ confirmation }` = nom exact de l'hôtel |
| `GET`, `POST /api/admin/sauvegardes`, `GET /api/admin/sauvegardes/{nom}` | administrateur | Sauvegardes de la base centrale |

#### Commandes

| Commande | Effet |
|---|---|
| `php artisan gestionhotel:sauvegarder` | Sauvegarde la base centrale et tous les hôtels (`--hotel=<n>`, `--centrale`) |
| `php artisan gestionhotel:restaurer --hotel=<n>` | Restaure un hôtel (choix dans la liste, ou `--fichier=<nom>`) |
| `php artisan gestionhotel:restaurer --centrale` | Restaure la base centrale (uniquement par cette commande) |

#### Règles

- Une sauvegarde est un `.zip` : `base.sql` (toute la base, une instruction par ligne), `sauvegarde.json`
  (hôtel, type, date, moteur) et, pour un hôtel, ses fichiers (`fichiers/logo/...`). Elle est produite en PHP
  (`App\Support\BaseSql`), sans `mysqldump` ; `base.sql` peut aussi être rejoué avec le client `mysql`.
- Rangement : `storage/app/private/sauvegardes/centrale/` et `.../hotel_<idSociete>/`, fichiers
  `AAAA-MM-JJ_HHMMSS_TYPE.zip` (types : MANUELLE, AUTOMATIQUE, AVANT_RESTAURATION). Réglages dans `.env` :
  `SAUVEGARDE_DOSSIER`, `SAUVEGARDE_CONSERVATION_JOURS` (14), `SAUVEGARDE_HEURE` (02:00, UTC).
- Chaque nuit, le planificateur sauvegarde toutes les bases puis supprime les sauvegardes trop anciennes ;
  la plus récente de chaque hôtel est toujours gardée. En production, `schedule:run` est lancé chaque minute (cron).
- **Restaurer un hôtel** remplace sa base et ses fichiers ; ses comptes et son abonnement (base centrale) ne
  changent pas. L'état actuel est d'abord sauvegardé (AVANT_RESTAURATION) ; si la restauration échoue, il est
  remis automatiquement. Une sauvegarde ancienne est mise à niveau par les migrations. Si la base de l'hôtel
  n'existe plus (serveur réinstallé), elle est recréée.
- Une restauration n'accepte qu'une sauvegarde de **ce** hôtel, faite avec le même moteur de base, et un
  `base.sql` ne contenant que `DROP TABLE IF EXISTS`, `CREATE TABLE`, `INSERT INTO`, `CREATE INDEX`.
  Une seule sauvegarde ou restauration à la fois par hôtel (409 sinon).
- Mise en production : [documentation/installation-production.md](documentation/installation-production.md),
  configuration Nginx d'exemple dans [`deploiement/`](deploiement/) et script de mise à jour
  `deploiement/mettre-a-jour.sh`.

### Deux niveaux de base de données

| Base | Nom | Contenu |
|---|---|---|
| **Centrale** (une seule) | `gestionhotel_central` | `societe`, `utilisateur`, `administrateur`, `formule`, `abonnement`, `paiementabonnement`, `transactionpaiement`, jetons Sanctum |
| **Hôtel** (une par société) | `gestionhotel_hotel_<idSociete>` | `categoriechambre`, `chambre`, `client`, `reservation`, `occupation`, `paiementoccupation` |

Le nom de la base d'un hôtel est stocké dans `societe.nomBase`.
Le préfixe se règle avec `TENANCY_DB_PREFIX` dans `.env`.

**Script SQL de référence :** [`backend/database/sql/gestionhotel.sql`](backend/database/sql/gestionhotel.sql)
crée la base centrale et un exemple de base d'hôtel (`gestionhotel_hotel_exemple`). Chaque table est
préfixée par le nom de sa base : on peut l'exécuter depuis MySQL Workbench, phpMyAdmin ou
`mysql -u root -p < gestionhotel.sql` sans sélectionner de base. Il sert à consulter le modèle ;
l'application, elle, crée ses bases avec `composer setup` et les migrations.
Si une migration change, régénérez-le (structure seule, sans données) avec `mysqldump --no-data`.

### Inscription d'un hôtel

`POST /api/inscription` appelle `App\Services\InscriptionService`. L'enregistrement de la
`Societe` déclenche automatiquement, dans `TenancyServiceProvider` :

1. la création de la base `gestionhotel_hotel_<idSociete>` ;
2. l'exécution des migrations de `database/migrations/hotel`.

Le service crée ensuite le compte du gérant. **Si une étape échoue, tout ce qui a été créé est
supprimé**, y compris la base : aucun hôtel ne reste à moitié inscrit.

Si le nom de base est déjà pris, par exemple par une ancienne base conservée après une remise à
zéro de la base centrale, un suffixe est ajouté (`gestionhotel_hotel_1_2`). Une base existante
n'est donc jamais réutilisée ni effacée.

> **Supprimer une Société ne supprime PAS sa base**, par sécurité. La suppression d'une base
> d'hôtel est irréversible : pour mettre un hôtel hors service, on le **suspend** (espace administrateur).

### Connexion et bascule sur la base de l'hôtel

Angular envoie chaque requête à l'API avec l'en-tête `Authorization: Bearer <jeton>`. L'API la traite
en trois étapes :

1. **auth:sanctum** : le jeton est vérifié dans la base **centrale**, ce qui donne l'utilisateur.
2. **hotel** : à partir de l'utilisateur, on retrouve sa société (hôtel) ; on vérifie que le compte est
   actif et que l'hôtel n'est pas suspendu, puis `tenancy()->initialize()` bascule sur la base de l'hôtel.
3. **contrôleur** : les modèles « hotel » lisent et écrivent dans la base de **cet** hôtel uniquement.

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

- **Cache** : le cache n'est pas isolé par hôtel (`CacheTenancyBootstrapper` nécessite Redis). Ce n'est pas
  gênant aujourd'hui : le cache ne contient aucune donnée d'hôtel (limites de tentatives, verrous des
  sauvegardes). Si un module met un jour des données d'hôtel en cache, il faudra préfixer les clés par
  hôtel ou passer à Redis.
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
| M0 | Socle technique | Terminé |
| M1 | Inscription d'un hôtel, authentification, utilisateurs et rôles | Terminé |
| M2 | Paramétrage de l'hôtel (infos, catégories, chambres) | Terminé |
| M3 | Clients | Terminé |
| M4 | Réservations | Terminé |
| M5 | Occupations (check-in, check-out, facture, fiche de police) | Terminé |
| M6 | Tableau de bord et états | Terminé |
| M7 | Abonnements SaaS (formules, paiements, blocage si expiré) | Terminé |
| M8 | Sauvegarde/restauration par hôtel, mise en production | Terminé |

### Branches Git

- `main` : versions livrées, stables
- `develop` : intégration du travail en cours. Chaque module se développe sur une branche
  `feature/mX-...` créée depuis `develop`.

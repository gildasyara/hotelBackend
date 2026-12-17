# Guide d'installation en production

Ce guide met Gestion Hôtel en ligne sur un serveur **Ubuntu 24.04** (VPS), avec Nginx, PHP 8.4,
MySQL 8 et un certificat HTTPS gratuit (Let's Encrypt).

Les commandes sont à taper sur le serveur, connecté en SSH avec un compte qui a le droit `sudo`.
Remplacez partout :

| Exemple dans ce guide | À remplacer par |
|---|---|
| `hotel.exemple.com` | votre nom de domaine |
| `MOT_DE_PASSE_MYSQL` | un mot de passe solide, choisi par vous (ne l'écrivez nulle part ailleurs que dans `.env`) |

> Pour installer le projet sur un poste de développement, suivez plutôt le [README](../README.md).

---

## 1. Ce qu'il faut avant de commencer

- Un serveur Ubuntu 24.04 : **2 Go de mémoire** et **20 Go de disque** suffisent pour démarrer.
- Un nom de domaine dont l'enregistrement **A** pointe vers l'adresse IP du serveur
  (chez votre registraire de domaine). Vérification : `ping hotel.exemple.com` répond avec l'IP du serveur.
- L'accès au dépôt Git du projet.

## 2. Installer les logiciels

```bash
sudo apt update && sudo apt upgrade -y

# PHP 8.4 : Ubuntu 24.04 ne fournit que PHP 8.3, on ajoute le depot ondrej/php (le plus utilise pour PHP)
sudo apt install -y software-properties-common
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update

# Serveur web, base de donnees, PHP et ses extensions
sudo apt install -y nginx mysql-server git unzip \
  php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml php8.4-curl \
  php8.4-zip php8.4-gd php8.4-intl php8.4-bcmath

# Composer (gestionnaire de dependances PHP)
curl -sS https://getcomposer.org/installer | sudo php -- --install-dir=/usr/local/bin --filename=composer

# Node.js 22 (pour compiler l'application Angular)
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs

# Certificat HTTPS
sudo apt install -y certbot python3-certbot-nginx
```

Vérification : `php -v` (8.4), `composer -V`, `node -v` (22), `mysql --version` (8.0).

## 3. Préparer MySQL

Sécuriser MySQL (répondez « oui » aux questions : suppression des comptes anonymes, de la base de test…) :

```bash
sudo mysql_secure_installation
```

Créer le compte MySQL de l'application. Il a tous les droits sur les bases dont le nom commence par
`gestionhotel_` (la base centrale `gestionhotel_central` et une base `gestionhotel_hotel_<n>` par hôtel,
créée automatiquement à chaque inscription) et sur aucune autre :

```bash
sudo mysql
```

```sql
CREATE USER 'gestionhotel'@'localhost' IDENTIFIED BY 'MOT_DE_PASSE_MYSQL';
GRANT ALL PRIVILEGES ON `gestionhotel\_%`.* TO 'gestionhotel'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

## 4. Récupérer le code

Tout le logiciel tourne sous l'utilisateur système `www-data` (celui de Nginx et PHP) : il possède les fichiers,
lance les tâches planifiées et les mises à jour. Cela évite les problèmes de droits sur les fichiers.

```bash
sudo chown www-data:www-data /var/www
sudo -u www-data -H git clone -b main https://github.com/gildasyara/hotelBackend.git /var/www/gestionhotel
```

> Si le dépôt est privé, GitHub demande un identifiant et un **jeton d'accès** (Settings, puis Developer settings,
> puis Personal access tokens), à la place du mot de passe.

## 5. Installer le backend (Laravel)

```bash
cd /var/www/gestionhotel/backend
sudo -u www-data -H cp .env.example .env
sudo -u www-data -H nano .env
```

Dans `.env`, modifiez ces lignes (les autres peuvent rester telles quelles) :

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://hotel.exemple.com
FRONTEND_URL=https://hotel.exemple.com

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_HOST=127.0.0.1
DB_DATABASE=gestionhotel_central
DB_USERNAME=gestionhotel
DB_PASSWORD="MOT_DE_PASSE_MYSQL"

# Coordonnees affichees aux hotels pour payer leur abonnement
PLATEFORME_NOM="Gestion Hôtel"
PLATEFORME_TELEPHONE="+226 .. .. .. .."
PLATEFORME_EMAIL=contact@exemple.com
```

> **Paiement en ligne.** Laissez `PAIEMENT_PASSERELLE` vide : en production, le paiement en ligne reste
> désactivé et les hôtels paient auprès de la plateforme. Le mode essai (`simulation`) est toujours ignoré en
> production. Le paiement en ligne s'active quand la passerelle du vrai opérateur (Orange Money, Moov Money) est
> branchée : voir la section « Paiement en ligne » du README.

> **`APP_DEBUG=false` est obligatoire en production** : sinon, une erreur afficherait des détails techniques
> (chemins, requêtes) à n'importe quel visiteur.

Puis installer et préparer les bases :

```bash
sudo -u www-data -H composer install --no-dev --optimize-autoloader
sudo -u www-data -H php artisan gestionhotel:installer
sudo -u www-data -H php artisan optimize
```

L'installateur vérifie PHP et MySQL, génère la clé de l'application (`APP_KEY`), crée la base centrale,
lance les migrations et enregistre les formules d'abonnement (à la première installation seulement : ensuite,
les prix et limites réglés par l'administrateur sont conservés). Il doit se terminer par
« Installation terminee ».

> `php artisan optimize` met la configuration en cache. **Après toute modification de `.env`**, relancez-le,
> sinon la modification n'est pas prise en compte.

Créer le compte de l'administrateur de la plateforme (le mot de passe est tapé dans le terminal, masqué) :

```bash
sudo -u www-data -H php artisan gestionhotel:admin
```

Ce compte se connecte sur `https://hotel.exemple.com/admin/connexion` (avec votre domaine). Aucun lien
n'y mène depuis la page de connexion des hôtels : ajoutez cette adresse aux favoris de votre navigateur.
Pour un mot de passe oublié, relancez la même commande avec le même identifiant.

## 6. Compiler le frontend (Angular)

```bash
cd /var/www/gestionhotel/frontend
sudo -u www-data -H npm ci
sudo -u www-data -H npx ng build
```

Le résultat est dans `frontend/dist/frontend/browser` : ce sont des fichiers statiques servis par Nginx.

## 7. Configurer Nginx

```bash
sudo cp /var/www/gestionhotel/deploiement/nginx-gestionhotel.conf /etc/nginx/sites-available/gestionhotel
sudo nano /etc/nginx/sites-available/gestionhotel      # remplacer hotel.exemple.com par votre domaine
sudo ln -s /etc/nginx/sites-available/gestionhotel /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
```

`nginx -t` doit répondre « syntax is ok » et « test is successful ».
Si la version de PHP n'est pas 8.4, adaptez `php8.4-fpm.sock` dans le fichier (`ls /run/php/` donne le bon nom).

Vérification : `curl http://hotel.exemple.com/api/ping` répond `{"application":"Gestion Hotel","statut":"OK"}`.

## 8. Activer HTTPS

```bash
sudo certbot --nginx -d hotel.exemple.com
```

Certbot demande une adresse e-mail (alertes d'expiration), installe le certificat et propose de rediriger
`http` vers `https` : acceptez. Le certificat se renouvelle tout seul ; vérification :
`sudo certbot renew --dry-run`.

## 9. Pare-feu

```bash
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw enable
```

MySQL n'est accessible que depuis le serveur lui-même (réglage par défaut d'Ubuntu) : ne l'ouvrez pas sur Internet.

## 10. Tâches planifiées (sauvegardes de la nuit)

Laravel lance ses tâches planifiées si on l'appelle chaque minute :

```bash
sudo crontab -u www-data -e
```

Ajoutez cette ligne à la fin du fichier, puis enregistrez :

```cron
* * * * * cd /var/www/gestionhotel/backend && php artisan schedule:run >> /dev/null 2>&1
```

Vérification : `sudo -u www-data php /var/www/gestionhotel/backend/artisan schedule:list` affiche
la sauvegarde de toutes les bases chaque nuit (`0 2 * * *`, heure UTC) et le nettoyage des jetons de connexion.

---

## 11. Sauvegardes

### Ce qui est sauvegardé

| Quoi | Quand | Où |
|---|---|---|
| Base centrale (hôtels, comptes, abonnements) | chaque nuit à 2 h (UTC) | `backend/storage/app/private/sauvegardes/centrale/` |
| Chaque hôtel (sa base et son logo) | chaque nuit à 2 h (UTC) | `backend/storage/app/private/sauvegardes/hotel_<n>/` |

- Chaque sauvegarde est un fichier `.zip` (`base.sql`, `sauvegarde.json` et les fichiers de l'hôtel).
- Les sauvegardes de plus de **14 jours** sont supprimées ; la plus récente de chaque hôtel est toujours gardée.
  Réglages dans `.env` : `SAUVEGARDE_CONSERVATION_JOURS`, `SAUVEGARDE_HEURE`, `SAUVEGARDE_DOSSIER`
  (puis `php artisan optimize`).
- L'administrateur peut aussi sauvegarder, télécharger et restaurer un hôtel depuis l'espace `/admin`.
- Sauvegarde à la demande sur le serveur : `sudo -u www-data php artisan gestionhotel:sauvegarder`
  (options : `--hotel=<n>`, `--centrale`).

### Garder une copie hors du serveur

Des sauvegardes rangées sur le serveur ne protègent pas contre la perte du serveur lui-même.
**Copiez régulièrement le dossier des sauvegardes sur une autre machine**, par exemple chaque semaine,
depuis un ordinateur qui a accès au serveur en SSH :

```bash
scp -r utilisateur@hotel.exemple.com:/var/www/gestionhotel/backend/storage/app/private/sauvegardes ./sauvegardes-gestionhotel
```

(Le compte `utilisateur` doit pouvoir lire ce dossier : `sudo usermod -aG www-data utilisateur`, puis se reconnecter.)

### Restaurer un hôtel

- Depuis l'espace administrateur : fiche de l'hôtel, section **Sauvegardes**, bouton de restauration.
- Ou sur le serveur :

  ```bash
  cd /var/www/gestionhotel/backend
  sudo -u www-data php artisan gestionhotel:restaurer --hotel=<n>
  ```

Dans les deux cas, l'état actuel est d'abord sauvegardé (« Avant restauration ») : on peut revenir en arrière.
Les comptes et l'abonnement de l'hôtel (base centrale) ne changent pas.

### Reprendre après la perte du serveur

1. Installer un nouveau serveur en suivant ce guide (étapes 1 à 10).
2. Recopier les sauvegardes dans `backend/storage/app/private/sauvegardes/`
   (en gardant les sous-dossiers `centrale` et `hotel_<n>`), puis
   `sudo chown -R www-data:www-data /var/www/gestionhotel/backend/storage`.
3. Restaurer la base centrale, puis chaque hôtel (sa base est recréée si elle n'existe pas) :

   ```bash
   cd /var/www/gestionhotel/backend
   sudo -u www-data php artisan gestionhotel:restaurer --centrale
   sudo -u www-data php artisan gestionhotel:restaurer --hotel=1
   sudo -u www-data php artisan gestionhotel:restaurer --hotel=2
   # ... un hotel apres l'autre (liste : sudo -u www-data php artisan tenants:list)
   ```

> Le fichier `base.sql` d'une sauvegarde peut aussi être rejoué à la main dans une base vide :
> `mysql -u gestionhotel -p gestionhotel_hotel_1 < base.sql`.

---

## 12. Mettre à jour le logiciel

Quand une nouvelle version est publiée sur la branche `main` :

```bash
cd /var/www/gestionhotel
sudo -u www-data -H bash deploiement/mettre-a-jour.sh
```

Le script sauvegarde toutes les bases, met le site en maintenance quelques instants, récupère le code,
met à jour le backend (dépendances, migrations de toutes les bases, caches), remet le site en ligne
et recompile le frontend. Il s'arrête à la première erreur.

---

## 13. Vérifications après l'installation

- `https://hotel.exemple.com` affiche la page de connexion, avec le cadenas HTTPS.
- `http://hotel.exemple.com` redirige vers `https://`.
- Inscription d'un hôtel d'essai, connexion, création d'une chambre et d'un client.
- Une facture PDF et un état Excel s'ouvrent.
- `https://hotel.exemple.com/admin` : connexion de l'administrateur, l'hôtel d'essai apparaît.
- Sur la fiche de l'hôtel, **Sauvegarder maintenant**, puis téléchargement du fichier.
- Le lendemain : une sauvegarde « Automatique » apparaît pour chaque hôtel.
- `https://hotel.exemple.com/.env` est refusé (erreur 403) : ce fichier n'est jamais servi.
- Une adresse inexistante de l'API (`/api/inconnue`) répond 404, sans détail technique.

## 14. En cas de problème

| Symptôme | Où regarder |
|---|---|
| Page blanche ou « 502 Bad Gateway » | `sudo systemctl status php8.4-fpm` ; `sudo tail -50 /var/log/nginx/error.log` |
| Erreur 500 de l'API | `sudo tail -100 /var/www/gestionhotel/backend/storage/logs/laravel-$(date +%F).log` |
| « Permission denied » dans les journaux | `sudo chown -R www-data:www-data /var/www/gestionhotel` |
| Modification de `.env` sans effet | `sudo -u www-data php artisan optimize` |
| Pas de sauvegarde automatique | `sudo crontab -u www-data -l` (ligne de l'étape 10 présente ?) |
| Certificat expiré | `sudo certbot renew` |

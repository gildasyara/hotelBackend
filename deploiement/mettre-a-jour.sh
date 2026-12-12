#!/usr/bin/env bash
#
# Gestion Hotel : mise a jour du serveur de production apres une nouvelle version sur la branche main.
#
#   cd /var/www/gestionhotel && sudo -u www-data bash deploiement/mettre-a-jour.sh
#
# 1. sauvegarde toutes les bases (on peut revenir en arriere) ;
# 2. recupere le code ;
# 3. met a jour le backend (dependances, migrations de toutes les bases, caches) ;
# 4. recompile le frontend.
#
# Le site reste en maintenance (reponse 503) pendant les etapes 2 et 3.
# S'arrete a la premiere erreur.

set -euo pipefail

DOSSIER="$(cd "$(dirname "$0")/.." && pwd)"
cd "$DOSSIER/backend"

remettre_en_ligne() {
    php artisan up || true
}

echo "> Sauvegarde de toutes les bases"
php artisan gestionhotel:sauvegarder

echo "> Mise en maintenance"
php artisan down --retry=60
trap remettre_en_ligne EXIT

echo "> Recuperation du code"
git -C "$DOSSIER" pull --ff-only

echo "> Backend"
composer install --no-dev --optimize-autoloader --no-interaction
php artisan gestionhotel:installer --no-interaction
php artisan optimize

echo "> Remise en ligne"
php artisan up
trap - EXIT

echo "> Frontend"
cd "$DOSSIER/frontend"
npm ci --no-audit --no-fund
npx ng build

echo "Mise a jour terminee."

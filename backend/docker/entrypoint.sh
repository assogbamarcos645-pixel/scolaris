#!/usr/bin/env sh
set -e

echo "==> Demarrage de l'entrypoint Scolaris..."

# Verification de la presence de la cle d'application APP_KEY
if [ -z "$APP_KEY" ]; then
    echo "AVERTISSEMENT: APP_KEY non definie dans l'environnement, generation d'une cle temporaire..."
    export APP_KEY=$(php artisan key:generate --show --no-ansi)
fi

# Resolution du port Render ($PORT par defaut 8000 ou 10000)
PORT="${PORT:-8000}"
echo "==> Port detecte : $PORT"

# Migrations automatiques en production (non-bloquant)
if [ -n "$DB_HOST" ] || [ -n "$DB_URL" ]; then
    echo "==> Execution des migrations (force)..."
    php artisan migrate --force --no-interaction || echo "Avertissement lors des migrations."
fi

# Donnees de demonstration (idempotent) si SEED_DEMO=true
# Le Shell Render n'est pas disponible en offre gratuite : le seeder est donc lance au demarrage.
if [ "$SEED_DEMO" = "true" ]; then
    echo "==> Chargement des donnees de demonstration (DemoSeeder)..."
    php artisan db:seed --class=DemoSeeder --force --no-interaction || echo "AVERTISSEMENT: DemoSeeder en echec, voir les logs ci-dessus."
fi

# Mise en cache de la configuration et des routes
echo "==> Optimisation des caches Laravel..."
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

echo "==> Lancement du serveur Web Scolaris sur 0.0.0.0:$PORT..."

# Demarrage avec php artisan serve
exec php artisan serve --host=0.0.0.0 --port="$PORT"

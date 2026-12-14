#!/usr/bin/env sh
set -e

echo "==> Demarrage de l'entrypoint Scolaris (Nginx + PHP-FPM)..."

# Verification de la presence de la cle d'application APP_KEY
if [ -z "$APP_KEY" ]; then
    echo "AVERTISSEMENT: APP_KEY non definie dans l'environnement, generation d'une cle temporaire..."
    export APP_KEY=$(php artisan key:generate --show --no-ansi)
fi

# Resolution du port Render ($PORT par defaut 8000 ou 10000)
PORT="${PORT:-8000}"
echo "==> Port detecte : $PORT"

# Generation de la configuration Nginx sur le port dynamique
mkdir -p /etc/nginx/http.d /run/nginx
sed "s/__PORT__/${PORT}/g" /var/www/html/docker/nginx.conf.template > /etc/nginx/http.d/default.conf

# Migrations automatiques en production (non-bloquant)
if [ -n "$DB_HOST" ] || [ -n "$DB_URL" ] || [ -n "$DATABASE_URL" ]; then
    echo "==> Execution des migrations (force)..."
    php artisan migrate --force --no-interaction || echo "Avertissement lors des migrations."
fi

# Donnees de demonstration (idempotent) si SEED_DEMO=true
if [ "$SEED_DEMO" = "true" ]; then
    echo "==> Chargement des donnees de demonstration (DemoSeeder)..."
    php artisan db:seed --class=DemoSeeder --force --no-interaction || echo "AVERTISSEMENT: DemoSeeder en echec, voir les logs ci-dessus."
fi

# Mise en cache de la configuration, des routes et des vues
echo "==> Optimisation des caches Laravel..."
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

# Permissions pour les workers PHP-FPM (www-data)
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

echo "==> Lancement de PHP-FPM..."
php-fpm -D

echo "==> Lancement de Nginx sur 0.0.0.0:$PORT..."
exec nginx -g "daemon off;"

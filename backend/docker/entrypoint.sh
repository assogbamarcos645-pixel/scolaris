#!/usr/bin/env sh
set -e

echo "==> Demarrage de l'entrypoint Scolaris..."

# Verification de la presence de la cle d'application APP_KEY
if [ -z "$APP_KEY" ]; then
    echo "AVERTISSEMENT: APP_KEY non definie dans l'environnement, generation d'une cle temporaire..."
    export APP_KEY=$(php artisan key:generate --show --no-ansi)
fi

# Attente de disponibilite de la base de donnees PostgreSQL si configuree
if [ -n "$DB_HOST" ] && [ "$DB_CONNECTION" = "pgsql" ]; then
    echo "==> Attente de la base de donnees PostgreSQL ($DB_HOST:${DB_PORT:-5432})..."
    max_tries=30
    count=0
    until nc -z -w 2 "$DB_HOST" "${DB_PORT:-5432}" >/dev/null 2>&1 || [ $count -ge $max_tries ]; do
        sleep 1
        count=$((count + 1))
    done
    if [ $count -ge $max_tries ]; then
        echo "AVERTISSEMENT: La base de donnees n'a pas repondu apres 30s. Poursuite des migrations..."
    else
        echo "==> Base de donnees PostgreSQL connectee avec succes."
    fi
fi

# Migrations automatiques en production
echo "==> Execution des migrations (force)..."
php artisan migrate --force --no-interaction || echo "Erreur ou avertissement lors des migrations."

# Mise en cache de la configuration et des routes
echo "==> Optimisation des caches Laravel..."
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

# Resolution du port Render ($PORT par defaut 10000 ou 8000)
PORT="${PORT:-8000}"
echo "==> Lancement du serveur Web Scolaris sur le port $PORT..."

# Demarrage avec php artisan serve
exec php artisan serve --host=0.0.0.0 --port="$PORT"

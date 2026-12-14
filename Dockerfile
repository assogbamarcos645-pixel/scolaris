FROM php:8.4-cli-alpine

# Installation des dépendances système nécessaires
RUN apk add --no-cache \
    postgresql-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libzip-dev \
    zip \
    unzip \
    git \
    netcat-openbsd \
    oniguruma-dev

# Configuration et installation des extensions PHP
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_pgsql \
        pgsql \
        gd \
        mbstring \
        zip \
        bcmath \
        opcache

# Installation de Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Définition du répertoire de travail
WORKDIR /var/www/html

# Copie préalable des dépendances pour mise en cache Docker
COPY backend/composer.json backend/composer.lock ./

# Installation des dépendances PHP sans dépendances dev
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

# Copie du code source backend
COPY backend/ .

# Génération de l'autoloader optimisé
RUN composer dump-autoload --optimize --no-dev

# Permissions pour le stockage et le cache
RUN mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache storage/logs bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && sed -i 's/\r$//' docker/entrypoint.sh \
    && chmod +x docker/entrypoint.sh

# Exposer les ports courants (Render utilise 8000 ou 10000)
ENV PORT=8000
EXPOSE 8000 10000

# Script de démarrage
ENTRYPOINT ["docker/entrypoint.sh"]

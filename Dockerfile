FROM php:8.4-fpm-alpine

# Installation des dependances systeme et Nginx
RUN apk add --no-cache \
    nginx \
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

# Definition du repertoire de travail
WORKDIR /var/www/html

# Copie prealable des dependances pour mise en cache Docker
COPY backend/composer.json backend/composer.lock ./

# Installation des dependances PHP sans dependances dev
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

# Copie du code source backend
COPY backend/ .

# Generation de l'autoloader optimise
RUN composer dump-autoload --optimize --no-dev

# Configuration PHP (OPcache) et pool PHP-FPM
RUN cp docker/php.ini /usr/local/etc/php/conf.d/99-scolaris.ini \
    && cp docker/www.conf /usr/local/etc/php-fpm.d/www.conf

# Permissions et normalisation des fins de ligne
RUN mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache storage/logs bootstrap/cache /run/nginx \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && sed -i 's/\r$//' docker/entrypoint.sh docker/nginx.conf.template \
    && chmod +x docker/entrypoint.sh

# Exposer les ports courants (Render utilise 8000 ou 10000)
ENV PORT=8000
EXPOSE 8000 10000

# Script de demarrage (migrations, caches, PHP-FPM + Nginx)
ENTRYPOINT ["docker/entrypoint.sh"]

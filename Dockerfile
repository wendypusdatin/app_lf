# Tahap 1: Build aset frontend (Vite / Tailwind / Filament)
FROM node:20-alpine AS frontend
WORKDIR /app
COPY package*.json ./
RUN npm install
COPY . .
RUN npm run build

# Tahap 2: Runtime PHP 8.3 + FrankenPHP + Ekstensi Filament & PostgreSQL
FROM dunglas/frankenphp:php8.3-alpine

# Instal ekstensi PHP wajib untuk Laravel, Filament, dan PostgreSQL
RUN install-php-extensions \
    pdo_pgsql \
    pgsql \
    intl \
    zip \
    gd \
    bcmath \
    opcache \
    redis

# Instal Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Salin file composer terlebih dahulu agar cache build cepat
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

# Salin seluruh kode aplikasi & hasil build frontend dari Tahap 1
COPY . .
COPY --from=frontend /app/public/build ./public/build

# Optimasi autoloader & atur hak akses folder storage
RUN composer dump-autoload --optimize \
    && mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Pastikan FrankenPHP melayani HTTP polos di port 80 (SSL diurus Traefik K3s)
ENV SERVER_NAME=":80"

EXPOSE 80

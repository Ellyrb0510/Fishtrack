FROM node:22-bookworm-slim AS frontend

WORKDIR /var/www/html

COPY package.json package-lock.json ./

RUN npm ci

COPY resources ./resources
COPY vite.config.js ./

RUN npm run build


FROM php:8.5-cli-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libicu-dev \
        libglib2.0-0 \
        libonig-dev \
        libpq-dev \
        libzip-dev \
        python3 \
        python3-venv \
        unzip \
    && docker-php-ext-install bcmath intl mbstring pdo_pgsql zip \
    && rm -rf /var/lib/apt/lists/*

COPY config/php-upload.ini /usr/local/etc/php/conf.d/zz-fishtrack-upload.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY python_service/requirements-render.txt /tmp/fishtrack-python-requirements.txt

RUN python3 -m venv /opt/fishtrack-python \
    && /opt/fishtrack-python/bin/pip install --no-cache-dir --upgrade pip \
    && /opt/fishtrack-python/bin/pip install --no-cache-dir -r /tmp/fishtrack-python-requirements.txt

WORKDIR /var/www/html

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --optimize-autoloader \
    --prefer-dist

COPY . .
COPY --from=frontend /var/www/html/public/build ./public/build

RUN composer dump-autoload --no-dev --no-interaction --no-scripts --optimize \
    && php artisan package:discover --ansi \
    && mkdir -p \
        bootstrap/cache \
        storage/app/private \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
    && chmod -R ug+rwx bootstrap/cache storage

ENV PORT=10000

EXPOSE 10000

CMD ["sh", "-c", "set -e; php artisan migrate --force --no-interaction; /opt/fishtrack-python/bin/uvicorn main:app --app-dir python_service --host 127.0.0.1 --port 8100 & php artisan queue:work database --sleep=1 --tries=1 --timeout=82800 --no-interaction & exec php artisan serve --host=0.0.0.0 --port=\"${PORT:-10000}\" --no-reload"]

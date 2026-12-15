FROM node:22-bookworm-slim AS frontend

WORKDIR /var/www/html

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY resources ./resources
COPY vite.config.js ./

RUN npm run build


FROM php:8.5-cli-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        bash \
        libicu-dev \
        libglib2.0-0 \
        libgl1 \
        libonig-dev \
        libpq-dev \
        libzip-dev \
        python3 \
        python3-venv \
        unzip \
    && docker-php-ext-install bcmath intl mbstring pdo_mysql pdo_pgsql zip \
    && rm -rf /var/lib/apt/lists/*

COPY config/php-upload.ini /usr/local/etc/php/conf.d/zz-fishtrack-upload.ini
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY python_service/requirements.txt /tmp/fishtrack-python-requirements.txt

RUN python3 -m venv /opt/fishtrack-python \
    && /opt/fishtrack-python/bin/pip install --no-cache-dir --upgrade pip \
    && /opt/fishtrack-python/bin/pip install --no-cache-dir -r /tmp/fishtrack-python-requirements.txt \
    && /opt/fishtrack-python/bin/pip uninstall --yes opencv-python opencv-contrib-python \
    && /opt/fishtrack-python/bin/pip install --no-cache-dir --force-reinstall --no-deps opencv-python-headless==4.11.0.86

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
COPY docker/start-fishtrack.sh /usr/local/bin/start-fishtrack

RUN composer dump-autoload --no-dev --no-interaction --no-scripts --optimize \
    && php artisan package:discover --ansi \
    && mkdir -p \
        bootstrap/cache \
        storage/app/private \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        /var/lib/fishtrack/private \
        /var/lib/fishtrack/models \
    && chmod +x /usr/local/bin/start-fishtrack \
    && chmod -R ug+rwx bootstrap/cache storage

ENV PORT=8080 \
    FISHTRACK_PRIVATE_STORAGE=/var/lib/fishtrack/private \
    FISHTRACK_MODEL_PATH=/var/lib/fishtrack/models/best.pt

EXPOSE 8080

CMD ["bash", "/usr/local/bin/start-fishtrack"]

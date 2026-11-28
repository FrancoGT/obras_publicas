# syntax=docker/dockerfile:1
#
# Imagen de la aplicación Obras Públicas (CodeIgniter 4 + PHP 8.4 + Apache).
#
#   docker compose up -d --build
#

# ---------------------------------------------------------------------------
# Etapa 1: dependencias PHP con Composer (sin paquetes de desarrollo)
# ---------------------------------------------------------------------------
FROM composer:2 AS vendor

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --no-scripts \
        --prefer-dist \
        --optimize-autoloader \
        --ignore-platform-reqs

# ---------------------------------------------------------------------------
# Etapa 2: imagen final PHP 8.4 + Apache
# ---------------------------------------------------------------------------
FROM php:8.4-apache

# Extensiones requeridas por CodeIgniter 4 y la aplicación: intl, mysqli
# (mbstring y json ya vienen compiladas en la imagen oficial).
RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev \
    && docker-php-ext-install -j"$(nproc)" intl mysqli opcache \
    && rm -rf /var/lib/apt/lists/*

# Configuración de PHP y Apache
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && a2enmod rewrite headers
COPY docker/php/app.ini   "$PHP_INI_DIR/conf.d/zz-app.ini"
COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

# Código de la aplicación (ver .dockerignore: no se copian .env, vendor, _ci3_legacy, db...)
COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=vendor /app/vendor ./vendor

# writable/ debe ser escribible por Apache (www-data)
RUN chmod -R 775 writable

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl -fsS -o /dev/null http://localhost/login || exit 1

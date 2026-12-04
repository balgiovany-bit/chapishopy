# syntax=docker/dockerfile:1
#
# Imagen de Chapishopy en cuatro etapas:
#   vendor   → dependencias de Composer sin las de desarrollo
#   recursos → CSS y JS compilados con Vite
#   app      → PHP-FPM 8.4 con las extensiones que la aplicación usa (también corre la cola y el scheduler)
#   web      → Nginx con los archivos públicos, delante de las réplicas de "app"

FROM composer:2 AS vendor
# Solo el entorno de demostración las incluye: el sembrado de datos de ejemplo usa Faker.
ARG DEPENDENCIAS_DESARROLLO=false
WORKDIR /app
COPY composer.json composer.lock ./
RUN if [ "$DEPENDENCIAS_DESARROLLO" = "true" ]; then SIN_DEV=""; else SIN_DEV="--no-dev"; fi \
    && composer install $SIN_DEV --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN if [ "$DEPENDENCIAS_DESARROLLO" = "true" ]; then SIN_DEV=""; else SIN_DEV="--no-dev"; fi \
    && composer dump-autoload --optimize $SIN_DEV --no-scripts

FROM node:22-alpine AS recursos
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
COPY app ./app
RUN npm run build

FROM php:8.4-fpm-alpine AS app
# bcmath (dinero e IVA), pdo_mysql, opcache, pcntl (señales del worker de colas), redis (sesión, caché y colas),
# gd con JPEG y WebP (fotos en el volumen compartido, AlmacenLocal) y exif (orientación de las fotos de teléfono).
RUN apk add --no-cache libjpeg-turbo libpng libwebp \
    && apk add --no-cache --virtual .compilar $PHPIZE_DEPS linux-headers libjpeg-turbo-dev libpng-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install pdo_mysql bcmath opcache pcntl gd exif \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .compilar \
    && rm -rf /tmp/pear
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-tienda.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/zz-tienda.conf
WORKDIR /var/www/html
COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=vendor /app/vendor ./vendor
COPY --chown=www-data:www-data --from=recursos /app/public/build ./public/build
RUN rm -f public/hot .env \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/public storage/app/comprobantes \
    && chown -R www-data:www-data storage bootstrap/cache
USER www-data
# Al arrancar, con las variables de entorno ya presentes: configuración, rutas y vistas en caché.
CMD ["sh", "-c", "php artisan optimize --no-interaction && exec php-fpm"]

FROM nginx:1.27-alpine AS web
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
# Punto de montaje del volumen de fotos, de www-data (82) como en "app": si este
# contenedor crea el volumen, PHP igual puede escribir en él.
RUN mkdir -p /var/www/html/public/storage && chown 82:82 /var/www/html/public/storage

# Web, antrean, dan penjadwal memakai image yang sama.
FROM serversideup/php:8.4-fpm-nginx AS dasar
ENV HEALTHCHECK_PATH=/up
# Jaringan Docker bawaan hanya IPv4. Tanpa ini, Nginx gagal mulai di server yang IPv6-nya dimatikan.
ENV NGINX_LISTEN_IP_PROTOCOL=ipv4

# Lokal: kode dipasang lewat volume. UID dan GID disamakan dengan pemilik folder di laptop.
FROM dasar AS lokal
ARG UID=1000
ARG GID=1000
USER root
RUN docker-php-serversideup-set-id www-data $UID:$GID \
    && docker-php-serversideup-set-file-permissions --owner $UID:$GID
USER www-data

# Server: kode dan library dimasukkan ke image.
FROM dasar AS produksi
ENV PHP_OPCACHE_ENABLE=1
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist
COPY --chown=www-data:www-data . .
RUN composer dump-autoload --optimize --no-dev

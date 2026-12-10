# syntax=docker/dockerfile:1
FROM php:8.3-apache

# Runtime extensions used by the app (no Composer packages required).
# fileinfo, openssl and session support ship with the official image.
RUN docker-php-ext-install -j"$(nproc)" pdo_sqlite sqlite3 pdo_mysql mbstring \
    && a2enmod rewrite headers expires deflate

COPY docker/php.ini /usr/local/etc/php/conf.d/bharatpulse.ini
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html
COPY . /var/www/html

RUN mkdir -p storage/uploads storage/chunks storage/logs \
    && chown -R www-data:www-data storage \
    && chmod -R 0775 storage

EXPOSE 80

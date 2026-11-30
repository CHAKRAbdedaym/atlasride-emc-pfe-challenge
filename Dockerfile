FROM node:20-alpine AS frontend
WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci
COPY assets ./assets
COPY templates ./templates
RUN npm run build

FROM php:8.3-apache AS runtime
# Signed Debian snapshot makes the evaluator build reproducible beyond release changes.
ARG DEBIAN_SNAPSHOT=20261129T000000Z
RUN sed -i "s|http://deb.debian.org/debian-security|https://snapshot.debian.org/archive/debian-security/${DEBIAN_SNAPSHOT}|g; s|http://deb.debian.org/debian|https://snapshot.debian.org/archive/debian/${DEBIAN_SNAPSHOT}|g" /etc/apt/sources.list.d/debian.sources \
    && printf 'Acquire::Check-Valid-Until "false";\n' > /etc/apt/apt.conf.d/99snapshot \
    && apt-get update --error-on=any && apt-get install -y --no-install-recommends libicu-dev libzip-dev unzip curl \
    && docker-php-ext-install -j2 pdo_mysql intl opcache zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*
RUN curl -fsSL https://getcomposer.org/download/2.8.12/composer.phar -o /usr/local/bin/composer \
    && echo 'f446ea719708bb85fcbf4ef18def5d0515f1f9b4d703f6d820c9c1656e10a2f2  /usr/local/bin/composer' | sha256sum -c - \
    && chmod +x /usr/local/bin/composer
WORKDIR /var/www/html
ENV APP_ENV=prod APP_DEBUG=0
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist --optimize-autoloader
COPY . .
COPY --from=frontend /build/public/assets ./public/assets
RUN cp docker/apache.conf /etc/apache2/sites-available/000-default.conf \
    && cp docker/php.ini /usr/local/etc/php/conf.d/atlasride.ini \
    && composer dump-autoload --no-dev --optimize --no-scripts && mkdir -p var && chown -R www-data:www-data var && chmod +x docker/entrypoint.sh
ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]
CMD ["apache2-foreground"]

FROM runtime AS test
RUN composer install --no-interaction --no-scripts --prefer-dist
ENV APP_ENV=test

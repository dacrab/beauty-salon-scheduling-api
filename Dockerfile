FROM php:8.3-fpm-alpine

ARG APP_USER=app
ARG APP_UID=1000

RUN apk add --no-cache nginx icu-dev oniguruma-dev libzip-dev sqlite-dev git \
    && docker-php-ext-install intl pdo pdo_sqlite opcache \
    && adduser -D -u ${APP_UID} -s /bin/sh ${APP_USER}

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts

COPY . .
COPY --chown=${APP_USER} docker/opcache.ini /usr/local/etc/php/conf.d/opcache.ini
COPY --chown=${APP_USER} docker/nginx.conf /etc/nginx/nginx.conf.template
COPY --chown=${APP_USER} docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY --chown=${APP_USER} docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN rm -f /usr/local/etc/php-fpm.d/www.conf \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache \
    && touch database/database.sqlite \
    && cp .env.example .env \
    && chown -R ${APP_USER} .env storage bootstrap/cache database

USER ${APP_USER}

ENV APP_ENV=production \
    APP_DEBUG=false \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/var/www/html/database/database.sqlite \
    API_TOKEN=demo-token-for-portfolio \
    PORT=8080

RUN php artisan key:generate \
    && php artisan migrate --force \
    && php artisan db:seed --force

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

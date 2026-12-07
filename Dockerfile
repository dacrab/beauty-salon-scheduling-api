# Build:  docker build -t beauty-salon-api .
# Run:    docker run -p 8080:8080 -e API_TOKEN=secret beauty-salon-api
FROM php:8.6-fpm-alpine@sha256:31d659619113bbf45ca69dfb04c7220f095c2b814d58ea373204aaa237eeb2a1

# nginx + php-fpm run as this unprivileged user (see docker/ for their configs).
ARG APP_USER=app
ARG APP_UID=1000

# Since PHP 8.5 OPcache is built into the PHP binary and always loaded, so it
# must not be passed to docker-php-ext-install (there is no shared module to
# compile). The PHP 8.6 image also no longer ships mbstring, which Laravel needs.
RUN apk add --no-cache nginx icu-dev oniguruma-dev libzip-dev sqlite-dev git bash \
    && docker-php-ext-install intl mbstring pdo pdo_mysql pdo_sqlite \
    && adduser -D -u ${APP_UID} -s /bin/sh ${APP_USER}

COPY --from=composer:2@sha256:5b2137f112f939a92788ceb5e55f54859d9dbf467a44037cf7760bdda949f365 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Dependencies are installed before the app code so the layer is cached.
COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts

COPY . .
COPY --chown=${APP_USER} docker/opcache.ini /usr/local/etc/php/conf.d/opcache.ini
COPY --chown=${APP_USER} docker/nginx.conf /etc/nginx/nginx.conf.template
COPY --chown=${APP_USER} docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY --chown=${APP_USER} docker/entrypoint.sh /usr/local/bin/entrypoint.sh

# The image's stock www pool listens on a socket; replace it with the app's own.
# .env is created here rather than copied so the build never depends on whether
# the developer happens to have one locally.
RUN rm -f /usr/local/etc/php-fpm.d/www.conf \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p storage/framework/{cache/data,sessions,views} storage/logs storage/api-docs bootstrap/cache \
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
    && php artisan db:seed --force \
    && php artisan l5-swagger:generate \
    && php artisan view:cache

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

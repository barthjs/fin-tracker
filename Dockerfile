FROM php:8.5-fpm-alpine AS base
WORKDIR /app

ENV APP_USER=application \
    PUID=1000 \
    PGID=1000 \
    S6_OVERLAY_VERSION=3.2.3.2 \
    S6_VERBOSITY=1

COPY --from=ghcr.io/mlocati/install-php-extensions /usr/bin/install-php-extensions /usr/local/bin/
RUN set -eux \
    && addgroup -g ${PGID} ${APP_USER} \
    && adduser -D -u ${PUID} -G ${APP_USER} -h /home/${APP_USER} -s /bin/sh ${APP_USER} \
    && apk add --no-cache \
    nginx \
    shadow \
    && wget -O /tmp/s6-overlay-noarch.tar.xz https://github.com/just-containers/s6-overlay/releases/download/v${S6_OVERLAY_VERSION}/s6-overlay-noarch.tar.xz \
    && wget -O /tmp/s6-overlay-x86_64.tar.xz https://github.com/just-containers/s6-overlay/releases/download/v${S6_OVERLAY_VERSION}/s6-overlay-x86_64.tar.xz \
    && tar -C / -Jxpf /tmp/s6-overlay-noarch.tar.xz \
    && tar -C / -Jxpf /tmp/s6-overlay-x86_64.tar.xz \
    && rm -f /tmp/s6-overlay-*.tar.xz \
    && install-php-extensions \
    intl \
    opcache \
    pdo_pgsql \
    zip \
    && rm -f /usr/local/bin/install-php-extensions \
    && rm -rf /usr/local/etc/php-fpm.d/*.conf

COPY docker/php/php.ini $PHP_INI_DIR/conf.d/

COPY docker/nginx/snippets /etc/nginx/snippets
COPY docker/nginx/nginx.conf /etc/nginx/nginx.conf

COPY docker/s6-overlay/base /etc/s6-overlay

FROM base AS dev

ENV PHP_IDE_CONFIG="serverName=fin-tracker"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=ghcr.io/mlocati/install-php-extensions /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=node:26-alpine /usr/local/bin/node /usr/local/bin/
COPY --from=node:26-alpine /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN set -eux \
    && ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx \
    && usermod -s /bin/zsh ${APP_USER} \
    && apk add --no-cache \
    bash \
    curl \
    git \
    libatomic \
    libstdc++ \
    zsh \
    zsh-vcs \
    && install-php-extensions \
    xdebug \
    && mv $PHP_INI_DIR/php.ini-development $PHP_INI_DIR/php.ini

COPY docker/php/php-dev.ini $PHP_INI_DIR/conf.d/
COPY docker/php/application.conf /usr/local/etc/php-fpm.d/application.conf

USER ${APP_USER}
RUN sh -c "$(curl -fsSL https://raw.githubusercontent.com/ohmyzsh/ohmyzsh/master/tools/install.sh)" "" --unattended
COPY docker/.zshrc /home/${APP_USER}/.zshrc
USER root

EXPOSE 8080

ENTRYPOINT ["/init"]

FROM base AS composer-builder

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.* ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts --no-progress

FROM node:26-alpine AS node-builder
WORKDIR /app

COPY package*.json .npmrc ./
RUN npm ci --omit=dev

COPY --from=composer-builder /app/vendor ./vendor
COPY --parents \
    public \
    resources \
    tsconfig.json \
    vite.config.ts \
    ./
RUN npm run build

FROM base AS prod

ARG VERSION=dev
ENV APP_VERSION=${VERSION}

RUN mv $PHP_INI_DIR/php.ini-production $PHP_INI_DIR/php.ini

COPY docker/php/php-prod.ini $PHP_INI_DIR/conf.d/
COPY docker/php/application.conf /usr/local/etc/php-fpm.d/application.conf

COPY docker/s6-overlay/prod /etc/s6-overlay

COPY --parents \
    app \
    bootstrap \
    config \
    database \
    lang \
    resources/icons \
    resources/views \
    routes \
    storage \
    artisan \
    composer.json \
    ./
COPY --from=composer-builder /app/vendor ./vendor
COPY --from=node-builder /app/public ./public

RUN --mount=type=bind,from=composer:2,source=/usr/bin/composer,target=/usr/bin/composer \
    composer dump-autoload --no-dev --no-interaction --optimize

RUN php artisan storage:link

EXPOSE 8080

ENTRYPOINT ["/init"]

HEALTHCHECK --interval=30s --timeout=3s --start-period=5s --retries=3 \
    CMD wget -q --spider http://localhost:8080/api/v1/up || exit 1

# OCC production image (FrankenPHP, built natively on the Pi by install.sh).
# Build context: repository root.  docker build -f .docker/prod/Dockerfile .
# Only dunglas/frankenphp is pulled: Composer and Node are added in throwaway build stages.

ARG FRANKENPHP_IMAGE=dunglas/frankenphp:1-php8.4-alpine

# --- base: PHP runtime + extensions shared by every stage ---
FROM ${FRANKENPHP_IMAGE} AS base
# pcntl: signal handling of the long-running commands (reverb:start, occ:live).
RUN install-php-extensions pdo_mysql pcntl
WORKDIR /app

# --- vendor: production PHP dependencies (no dev packages) ---
FROM base AS vendor
RUN install-php-extensions @composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress --prefer-dist
COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative --no-interaction \
    && php artisan package:discover --ansi

# --- assets: Vite build (Node only lives here) ---
FROM base AS assets
RUN apk add --no-cache nodejs npm
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund --ignore-scripts
COPY . .
# Tailwind scans framework views listed in resources/css/app.css (@source).
COPY --from=vendor /app/vendor/laravel/framework/src/Illuminate/Pagination/resources/views vendor/laravel/framework/src/Illuminate/Pagination/resources/views
RUN npm run build

# --- runtime ---
FROM base AS runtime
LABEL occ.app="occ"

# Host UID so the container can read the root .env (mode 600) mounted read-only.
ARG OCC_UID=1000

COPY .docker/prod/php.ini "$PHP_INI_DIR/conf.d/zz-occ.ini"
COPY .docker/prod/Caddyfile /etc/frankenphp/Caddyfile
COPY .docker/prod/entrypoint.sh /usr/local/bin/occ-entrypoint

COPY --from=vendor /app /app
COPY --from=assets /app/public/build /app/public/build

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && rm -rf /app/.docker /app/tests /app/node_modules /app/.env \
    && adduser -D -H -u "${OCC_UID}" occ \
    && mkdir -p /app/storage/framework/cache/data /app/storage/framework/views /app/storage/framework/sessions /app/storage/logs \
    && chown -R occ:occ /app/storage /app/bootstrap/cache /data/caddy /config/caddy

# frankenphp keeps its file capability (removing it would duplicate the 60 MB binary);
# compose keeps only NET_BIND_SERVICE (+ no-new-privileges) so the binary can still exec.
USER occ
ENV OCC_HTTP_PORT=8080

ENTRYPOINT ["occ-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]

# syntax=docker/dockerfile:1
FROM node:22-bookworm-slim@sha256:e9f565d32859f0cbfb52125eafe8be39390f24dac302dc3cdf566e8ba3ab21ee AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN node --version && npm ci --engine-strict --no-audit --no-fund
COPY resources ./resources
COPY public ./public
COPY vite.config.ts tsconfig.json ./
RUN npm run build

FROM dunglas/frankenphp:1-php8.4-bookworm@sha256:bd101be4e0f384dba7da85bfc8d13911998b4fee4ed42ec7959dc0e67619c161 AS php-base
RUN install-php-extensions pdo_pgsql pdo_sqlite intl zip opcache pcntl redis mbstring xml
RUN php -r 'if (PHP_VERSION_ID < 80401) exit(1); foreach (["pdo_pgsql", "redis", "zip", "intl", "mbstring", "openssl", "fileinfo"] as $ext) { if (!extension_loaded($ext)) exit(1); }'

FROM php-base AS dependencies
WORKDIR /app
COPY --from=composer:2@sha256:ca11f643d7791ebdd90a34fc20caf11380d434007ae539a9ea75cd9212e13dca /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock artisan LICENSE VERSAO_LOCAL.txt ./
COPY app ./app
COPY bootstrap ./bootstrap
COPY config ./config
COPY database ./database
COPY lang ./lang
COPY resources ./resources
COPY routes ./routes
COPY public ./public
COPY docs/THIRD_PARTY.md ./docs/THIRD_PARTY.md
COPY scripts/backup_contract.php scripts/migrate_legacy.php ./scripts/
RUN php -v && composer validate --strict --no-check-publish \
    && composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --optimize-autoloader \
    && composer check-platform-reqs --no-dev

# Ferramentas de teste sem credenciais, rede ou volumes da instância.
FROM dependencies AS checks
COPY --from=frontend /usr/local/bin/node /usr/local/bin/node
COPY --from=frontend /usr/local/lib/node_modules/npm /usr/local/lib/node_modules/npm
COPY --from=frontend /app/node_modules /app/node_modules
COPY --from=frontend /app/public/build /app/public/build
COPY package.json package-lock.json vite.config.ts tsconfig.json ./
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

FROM php-base AS runtime
WORKDIR /app
COPY --from=dependencies /app /app
COPY --from=frontend /app/public/build /app/public/build
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/99-cianita-import.ini /usr/local/etc/php/conf.d/99-cianita-import.ini
ENV CIANITA_PHP_MEMORY_LIMIT=512M CIANITA_PHP_POST_MAX_SIZE=128M
COPY docker/storage-guard.sh /usr/local/bin/cianita-storage-guard
COPY docker/backup-guard.sh /usr/local/bin/cianita-backup-guard
RUN mkdir -p /app/storage/app/private /app/storage/framework/cache/data /app/storage/framework/sessions /app/storage/framework/views /app/storage/logs /app/bootstrap/cache /data /config \
    && chown -R www-data:www-data /app/storage /app/bootstrap/cache /data /config
# O runtime usa portas >1024: retirar a capacidade de arquivo herdada,
# senão cap_drop ALL pode impedir execve do FrankenPHP (EPERM).
RUN set -eu; binary="$(command -v frankenphp)"; \
    if [ -n "$(getcap "$binary")" ]; then setcap -r "$binary"; fi; \
    test -z "$(getcap "$binary")"
RUN chmod 0755 /usr/local/bin/cianita-storage-guard /usr/local/bin/cianita-backup-guard \
    && command -v flock >/dev/null
ARG CIANITA_SOURCE_SHA=unversioned
LABEL org.cianita.storage-guard="1" org.cianita.source-sha="$CIANITA_SOURCE_SHA"
ENV SERVER_NAME=:8080
USER www-data
EXPOSE 8080
ENTRYPOINT ["/usr/local/bin/cianita-storage-guard"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile", "--adapter", "caddyfile"]

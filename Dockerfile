# syntax=docker/dockerfile:1

# Production image — Laravel 13 + Livewire pada FrankenPHP (Octane worker mode)
# Build: docker compose up -d --build

# --- Stage 1: build aset frontend (Vite + Tailwind) ---------------------------
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
RUN npm run build

# --- Stage 2: runtime FrankenPHP ----------------------------------------------
# Tag dipin: FrankenPHP 1.14.1 = PHP 8.6.0 (security release: JIT getenv
# use-after-free GHSA-2v8j-j26h-cpx5, NUL byte document root, CVE Mercure).
FROM dunglas/frankenphp:1.14.1-php8.6.0-bookworm

ENV TZ=Asia/Jakarta

# Guard: PHP runtime harus sesuai tag base image.
# Fallback bila perlu: turunkan tag ke 1.14.1-php8.5.13-bookworm (sesuaikan guard).
RUN php -r 'exit(version_compare(PHP_VERSION, "8.6.0", ">=") ? 0 : 1);' \
    || (echo "ERROR: PHP < 8.6.0 — tidak sesuai tag base image." && exit 1)

# pdo_mysql: DB | gd+exif: dompdf/gambar | intl: Laravel | zip: arsip/dompdf
# bcmath+pcntl: Octane | opcache: wajib untuk worker mode
# mbstring: wajib di image PHP 8.6 (tidak lagi bundled) — butuh laravel/framework
RUN set -eux; \
    install-php-extensions pdo_mysql gd intl zip bcmath exif pcntl opcache mbstring; \
    apt-get update; \
    apt-get install -y --no-install-recommends curl iputils-ping; \
    rm -rf /var/lib/apt/lists/*

# Guard: ekstensi kritis harus benar-benar ter-load sebelum image dipakai.
RUN php -r 'foreach (["mbstring","intl","pdo_mysql","gd","zip","bcmath","exif","pcntl","Zend OPcache","dom","fileinfo"] as $e) { if (!extension_loaded($e)) { fwrite(STDERR, "ERROR: ekstensi $e tidak ter-load.\n"); exit(1); } }'

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app-production.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Layer dependensi (ter-cache selama composer.lock tidak berubah).
# --no-scripts: package:discover dijalankan eksplisit setelah COPY source.
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --prefer-dist \
        --no-scripts \
        --optimize-autoloader \
    && composer clear-cache

# Guard: laravel/octane wajib ada (worker mode bergantung padanya)
RUN test -d vendor/laravel/octane \
    || (echo "ERROR: laravel/octane tidak ter-install." && exit 1)

COPY . .

# public/frankenphp-worker.php di-gitignore — fallback ke stub Octane,
# lalu rebuild autoload + hak akses.
RUN set -eux; \
    if [ ! -f public/frankenphp-worker.php ]; then \
        cp vendor/laravel/octane/src/Commands/stubs/frankenphp-worker.php public/frankenphp-worker.php; \
    fi; \
    composer dump-autoload --optimize --classmap-authoritative --no-interaction; \
    chmod 0755 docker/entrypoint.sh; \
    chown -R www-data:www-data storage bootstrap/cache

COPY --from=assets /app/public/build public/build

# Container berjalan sebagai root: binary FrankenPHP memakai file-cap (setcap)
# yang EPERM di bawah no-new-privileges/cap_drop ALL jika non-root.
# Port HTTP internal = APP_PORT (default 80, upstream central reverse proxy);
# 8080 = fallback tanpa Octane.
EXPOSE 80 8080

ENTRYPOINT ["/app/docker/entrypoint.sh"]

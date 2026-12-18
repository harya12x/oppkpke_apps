# syntax=docker/dockerfile:1
# =============================================================================
# rpkd-php — satu image untuk app (php-fpm), worker (queue:work), scheduler, dan
# migrasi OPPKPKE / RPKD Kotabaru (Laravel 13, PHP 8.3).
#
# Dibangun oleh CI (.github/workflows/ci.yml) dari checkout bersih; context = root repo:
#   docker build -f docker/php/Dockerfile -t rpkd-php:ci .
#
# Prinsip: image hanya berisi kode + aset statis. .env dan storage/ (lampiran
# chat, import Excel, log) dipasang saat runtime (secret file & volume).
# Dockerfile lama di root repo (single stage, node ikut di image) diganti file ini.
# =============================================================================
# Image dasar dipin ke DIGEST (bukan hanya tag): tag bisa dipindah pemiliknya
# ke isi lain, digest tidak. Dependabot (.github/dependabot.yml, ekosistem docker)
# mengusulkan digest baru tiap Senin setelah jeda 7 hari. Digest diambil
# 13 Des 2026 dengan: docker buildx imagetools inspect <image>

# -----------------------------------------------------------------------------
# 0. Composer binary
# -----------------------------------------------------------------------------
FROM composer:2.8@sha256:5248900ab8b5f7f880c2d62180e40960cd87f60149ec9a1abfd62ac72a02577c AS composer

# -----------------------------------------------------------------------------
# 1. Base runtime: PHP 8.3-FPM + ekstensi + paket sistem
# -----------------------------------------------------------------------------
# PHP dipatok ke rilis keamanan 17 Des 2026 (digest diambil 18 Des 2026).
FROM php:8.3.38-fpm-trixie@sha256:c24aed77ef82ee05681d34d564b016460f26279537ee15b3ec12e1d795915075 AS base

# SEGARKAN_OS diisi CI dengan nomor minggu (jadwal mingguan: unik per run); nilainya
# tidak dipakai, tetapi pergantiannya menggugurkan cache lapisan apt di bawah sehingga
# `apt-get upgrade` mengambil rilis keamanan Debian terbaru paling lambat seminggu sekali
# (pola yang sama dengan repo PMB).
ARG SEGARKAN_OS=lokal

# Ekstensi di luar bawaan image resmi (dom, xml, mbstring, fileinfo, dll. sudah ada):
#   pdo_mysql  MySQL                 gd     dompdf, phpspreadsheet (gambar)
#   zip        phpspreadsheet        intl   format angka/tanggal
#   bcmath     angka anggaran        pcntl  worker berhenti rapi saat deploy (SIGTERM)
#   opcache    performa              exif   orientasi gambar
# $savedAptMark sengaja tanpa kutip (daftar paket; pola resmi image PHP).
# DL3005: apt-get upgrade disengaja (lihat SEGARKAN_OS); tag image dasar tetap dipin.
# hadolint ignore=SC2086,DL3005
RUN set -eux; \
    savedAptMark="$(apt-mark showmanual)"; \
    apt-get update; \
    # Tambalan keamanan Debian yang terbit SETELAH image php resmi dibangun.
    DEBIAN_FRONTEND=noninteractive apt-get upgrade -y -o Dpkg::Options::=--force-confold; \
    apt-get install -y --no-install-recommends \
        libfreetype-dev libjpeg62-turbo-dev libpng-dev libwebp-dev \
        libzip-dev libicu-dev; \
    docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp; \
    docker-php-ext-install -j"$(nproc)" pdo_mysql gd zip intl bcmath pcntl opcache exif; \
    apt-mark auto '.*' > /dev/null; \
    [ -z "$savedAptMark" ] || apt-mark manual $savedAptMark > /dev/null; \
    find /usr/local -type f -executable -exec ldd '{}' ';' \
        | awk '/=>/ { so = $(NF-1); if (index(so, "/usr/local/") == 1) { next }; gsub("^/(usr/)?", "", so); printf "*%s\n", so }' \
        | sort -u \
        | xargs -r dpkg-query --search \
        | awk 'sub(":$", "", $1) { print $1 }' \
        | sort -u \
        | xargs -r apt-mark manual > /dev/null; \
    apt-get purge -y --auto-remove -o APT::AutoRemove::RecommendsImportant=false; \
    # Toolchain build ($PHPIZE_DEPS) dibiarkan terpasang oleh image php resmi Debian.
    # Ekstensi sudah dikompilasi di atas, jadi di production tidak dibutuhkan: compiler
    # di container = alat bagi penyerang, dan linux-libc-dev sendiri membawa ratusan CVE.
    apt-get purge -y --auto-remove autoconf dpkg-dev file g++ gcc libc6-dev make pkg-config re2c; \
    # Runtime: cgi-fcgi (health check php-fpm), sertifikat CA (SMTP/HTTPS keluar).
    apt-get install -y --no-install-recommends libfcgi-bin ca-certificates; \
    rm -rf /var/lib/apt/lists/*; \
    for e in pdo_mysql pcntl gd intl zip bcmath exif dom xml mbstring fileinfo; do php -m | grep -qix "$e"; done; \
    php -m | grep -qi 'zend opcache'; \
    command -v cgi-fcgi; \
    for t in gcc cc g++ make; do if command -v "$t"; then echo "toolchain $t masih ada di image" >&2; exit 1; fi; done; \
    if dpkg -s linux-libc-dev >/dev/null 2>&1; then echo "linux-libc-dev masih ada di image" >&2; exit 1; fi

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/php.ini        /usr/local/etc/php/conf.d/zz-rpkd.ini
COPY docker/php/www.conf       /usr/local/etc/php-fpm.d/zz-rpkd.conf
COPY docker/php/entrypoint.sh  /usr/local/bin/rpkd-entrypoint
COPY docker/php/healthcheck.sh /usr/local/bin/rpkd-healthcheck
RUN chmod 0755 /usr/local/bin/rpkd-entrypoint /usr/local/bin/rpkd-healthcheck

WORKDIR /var/www/html

# -----------------------------------------------------------------------------
# 2. Dependensi Composer (tanpa dev). Dipisah supaya layer cache awet.
# -----------------------------------------------------------------------------
FROM base AS vendor
COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist \
        --no-interaction --no-progress

# -----------------------------------------------------------------------------
# 3. Aset frontend (Vite 8 + Tailwind 4). laravel-vite-plugin/fonts mengunduh
#    font Instrument Sans saat build dan menyajikannya dari 'self' (cocok dengan CSP).
# -----------------------------------------------------------------------------
FROM node:22-bookworm-slim@sha256:bb1bfa8eeb0ecbb463fc52f1b689d147b73f53cc57ab6cf0d22eb27504e27070 AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
# --ignore-scripts: install script paket npm tidak dijalankan saat build (pola
# worm npm 2025 berjalan lewat postinstall).
RUN npm ci --ignore-scripts --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
# @source di resources/css/app.css memindai view paginasi Laravel.
COPY --from=vendor /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views \
     ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views
RUN npm run build && test -f public/build/manifest.json

# -----------------------------------------------------------------------------
# 4. Image akhir
# -----------------------------------------------------------------------------
FROM base AS runtime

COPY --from=vendor /var/www/html/vendor ./vendor
COPY --chown=root:root . .
COPY --from=assets /app/public/build ./public/build
COPY --from=composer /usr/bin/composer /usr/bin/composer

RUN set -eux; \
    composer dump-autoload --no-dev --optimize --no-scripts --no-interaction; \
    php artisan package:discover --ansi \
        || echo "PERINGATAN: package:discover gagal saat build; diulang di entrypoint"; \
    # Varian logo (sidebar, ikon tab, PDF) dibuat dari config app.logo → logo baru ikut rilis.
    # Gagal pun aman: App\Support\Brand otomatis memakai file logo sumber.
    php artisan brand:sync --ansi \
        || echo "PERINGATAN: brand:sync gagal saat build; logo memakai file sumber"; \
    rm /usr/bin/composer; \
    # Setara `php artisan storage:link`; root filesystem read-only saat runtime.
    ln -sfn ../storage/app/public public/storage; \
    # Kerangka storage/ dan bootstrap/cache disimpan di /opt/rpkd; saat runtime
    # storage/ adalah volume dan bootstrap/cache tmpfs (diisi entrypoint).
    mkdir -p /opt/rpkd storage bootstrap/cache; \
    cp -a storage /opt/rpkd/storage-skel; \
    cp -a bootstrap/cache /opt/rpkd/bootstrap-cache; \
    # Kode milik root, read-only bagi www-data.
    chown -R root:root /var/www/html; \
    chmod -R a+rX,go-w /var/www/html

ENV APP_ENV=production

USER 33:33
EXPOSE 9000
HEALTHCHECK --interval=15s --timeout=5s --start-period=30s --retries=3 \
    CMD ["rpkd-healthcheck"]
ENTRYPOINT ["rpkd-entrypoint"]
CMD ["php-fpm", "--nodaemonize"]

# CIS HRMS - production candidate Dockerfile (Phase 7A)
#
# PHP 8.4 + Apache (mod_php), built on the same OS-package/extension set
# validated in Phase 3B/4B/4C/4D (see PHASE-4C-COMPATIBILITY-REPORT.md and
# phase4d-image-inventory.txt for the evidence). This replaces the PHP 8.1
# Phase 3 Dockerfile as the normal build target; Dockerfile.php82-test and
# Dockerfile.php84-test remain untouched, disposable compatibility-test
# images and are not referenced by this file or by docker-compose.yml.
#
# mod_php (not PHP-FPM) chosen because the source's own .htaccess/.user.ini
# assume mod_php-style SetHandler (Phase 1 finding) - unchanged from Phase 3.
FROM php:8.4-apache

# --- OS packages: build-time -dev headers only, purged after the PHP
# extensions below are compiled. Their runtime shared libraries (libpng16,
# libjpeg62-turbo, libfreetype6, libzip4) are pulled in automatically as
# dependencies of the -dev packages and remain installed after the purge -
# only the compile-time headers/static-link files are removed.
#
# Phase 7B audit (PHASE7B_PACKAGE_AUDIT.md) removed three packages that were
# carried over from Phase 3 without individual verification:
#   - libxml2-dev, libonig-dev, libcurl4-openssl-dev: unnecessary. curl,
#     mbstring, and the xml extension family already ship precompiled in the
#     php:8.4-apache base image (confirmed via `php -m`); this Dockerfile
#     never runs docker-php-ext-install for any of them.
#   - default-mysql-client: removed. The application uses only the PHP
#     mysqli extension (bundled mysqlnd, a pure network-protocol client - see
#     the `ldd mysqli.so` evidence in PHASE7B_PACKAGE_AUDIT.md) to reach the
#     external MariaDB. No application code, cron job, healthcheck, or the
#     regression suite invokes mysql/mysqldump/mysqladmin (grepped across the
#     whole project - zero matches). This single package was the source of
#     all 13 CRITICAL Trivy findings in the Phase 7A image.
#
# The php base image keeps its C/C++ build toolchain ($PHPIZE_DEPS) installed. Once the extensions
# below are compiled it is not needed at runtime, so the part that ends in linux-libc-dev (kernel
# headers; CVE-2026-43185 has no Debian trixie fix) is purged explicitly. These 7 packages are
# exactly the hard-dependency closure of linux-libc-dev (libc6-dev depends on it, g++ and
# libstdc++-14-dev depend on libc6-dev); no runtime library is in it. Deliberately NOT
# "--auto-remove", so nothing else can be removed by accident.
RUN apt-get update \
    && apt-get install -y --no-install-recommends --only-upgrade \
        apache2 \
        apache2-bin \
        apache2-data \
        apache2-utils \
    && apt-get install -y --no-install-recommends \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libzip-dev \
    && docker-php-ext-configure gd --with-jpeg --with-freetype \
    && docker-php-ext-install -j"$(nproc)" gd mysqli zip exif bcmath opcache \
    && apt-get purge -y --auto-remove \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libzip-dev \
    && apt-get install -y --no-install-recommends \
        libpng16-16t64 \
        libjpeg62-turbo \
        libfreetype6 \
        libzip5 \
    && apt-get purge -y \
        g++ \
        g++-14 \
        g++-14-x86-64-linux-gnu \
        g++-x86-64-linux-gnu \
        libstdc++-14-dev \
        libc6-dev \
        linux-libc-dev \
    && rm -rf /var/lib/apt/lists/*

# --- PHP extensions (Phase 3/3B evidence: gd for ID-card/photo generation,
# mysqli for the app's only active DB API, zip for PHPExcel, exif for photo
# orientation, bcmath for composer deps, opcache for runtime performance).
# mbstring, curl, openssl, dom/xml/simplexml, json, session, ctype, filter,
# fileinfo, iconv, zlib, pdo/pdo_mysql already ship in the base image. ---

# --- Apache modules the source's .htaccess files require (Phase 1 finding) ---
RUN a2enmod rewrite headers remoteip

# --- php.ini: production settings (display_errors=Off, per Phase 4D's
# phase4d-security-findings.csv row 1). short_open_tag=On preserved - it is
# required by application source files, not a Docker-only convenience. ---
COPY docker/php84/php-production.ini /usr/local/etc/php/conf.d/zz-cis.ini

# --- Apache vhost: DocumentRoot is the app root itself (index.php and every
# sub-app directory - staff/, student/, hostel/, tv/, bs/, app/, widget/ -
# live side by side there today, each with its own .htaccess/RewriteBase).
# This vhost does not change that routing; see docker/apache/cis84.conf. ---
COPY docker/apache/cis84.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

# --- Application source ---
# .dockerignore already excludes secrets, backups, archives, logs, dangerous
# test endpoints, deployment tooling, and regression/ test tooling from this
# COPY. vendor/ is already present in the source tree (no Composer install
# step here - composer.json/composer.lock are not modified by this phase).
COPY --chown=www-data:www-data . /var/www/html

# img/global_images holds the committed default images (payroll front/back covers, logos) AND receives runtime uploads
# (payroll cover images, institution logos). A pod-local directory loses uploads on restart and is invisible to the other
# replicas, so it is replaced at container start by a symlink into the shared storage volume (storage-setup.sh). The
# committed defaults are kept here as a seed and copied into the volume only where missing - never overwritten.
RUN mkdir -p /usr/local/share/cis-seed \
    && mv /var/www/html/img/global_images /usr/local/share/cis-seed/global_images

# config/.htaccess denies HTTP access to config/ (Phase 2B); PHP include/require
# still works because that is filesystem access, not an HTTP request.

# --- Persistent storage symlink setup (idempotent, runs on every container
# start before Apache/PHP) - see docker/entrypoint/storage-setup.sh for the
# full safety rules (never deletes non-empty directories, never overwrites
# an unexpected existing symlink target). ---
COPY docker/entrypoint/entrypoint.sh /usr/local/bin/entrypoint.sh
COPY docker/entrypoint/storage-setup.sh /usr/local/bin/storage-setup.sh
RUN chmod +x /usr/local/bin/entrypoint.sh /usr/local/bin/storage-setup.sh

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]

EXPOSE 80

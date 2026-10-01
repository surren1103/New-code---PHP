#!/bin/sh
# CIS HRMS - container entrypoint wrapper. Runs idempotent setup steps, then
# hands off to the base php:8.4-apache image's own entrypoint unchanged, so
# normal Apache/PHP startup behavior (and `docker run <image> <cmd>`
# overrides) keep working exactly as they did before this file existed.
set -eu

/usr/local/bin/storage-setup.sh

exec docker-php-entrypoint "$@"

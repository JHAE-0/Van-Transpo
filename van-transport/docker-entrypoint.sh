#!/bin/sh
set -e

mkdir -p /tmp/laravel/views /tmp/laravel/cache /tmp/caddy/config /tmp/caddy/data

php artisan optimize || true

exec "$@"

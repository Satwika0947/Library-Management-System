#!/bin/sh
set -e

PORT="${PORT:-8080}"
sed -ri "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Ensure SQLite data directory is writable by Apache
mkdir -p "$(dirname "${DB_SQLITE_PATH:-/var/data/library.sqlite}")"
chown -R www-data:www-data "$(dirname "${DB_SQLITE_PATH:-/var/data/library.sqlite}")"

exec apache2-foreground

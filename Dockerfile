FROM php:8.2-apache

# Install PDO SQLite and MySQL extensions
RUN apt-get update \
    && apt-get install -y --no-install-recommends libsqlite3-dev \
    && docker-php-ext-install pdo pdo_sqlite pdo_mysql \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Set application document root to wadproject
COPY wadproject/ /var/www/html/

# Keep SQLite database outside web root with writable permissions
RUN mkdir -p /var/data \
    && chown -R www-data:www-data /var/data /var/www/html \
    && chmod -R 755 /var/www/html \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Lint every PHP file during build to catch syntax errors early
RUN find /var/www/html -name '*.php' -exec php -l {} +

# Default SQLite database path (can be overridden with MySQL env vars)
ENV DB_SQLITE_PATH=/var/data/library.sqlite

# Configure Apache to listen on Render's $PORT at container startup
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 8080
ENTRYPOINT ["docker-entrypoint.sh"]

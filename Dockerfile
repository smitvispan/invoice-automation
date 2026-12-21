FROM php:8.3-apache

# System dependencies, MariaDB & PHP extensions
RUN apt-get update && apt-get install -y \
    git unzip curl cron mariadb-server mariadb-client \
    libzip-dev libpng-dev libjpeg-dev libfreetype6-dev \
    libonig-dev libxml2-dev libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) pdo pdo_mysql mbstring zip gd intl xml \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Set Apache DocumentRoot to /var/www/html/public
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

WORKDIR /var/www/html

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction

COPY . .

RUN mkdir -p storage/invoices storage/uploads storage/backups storage/logs storage/cache/mpdf \
    && chown -R www-data:www-data storage \
    && chmod -R 775 storage

# Startup script: boot MariaDB, auto-initialize DB & admin if empty, start 1-min scheduler + Apache
RUN cat <<'EOF' > /usr/local/bin/start-invoiceflow.sh
#!/bin/bash
set -e

mkdir -p /run/mysqld
chown -R mysql:mysql /run/mysqld /var/lib/mysql

mariadbd --user=mysql --bind-address=127.0.0.1 --port=3306 &

for i in $(seq 1 30); do
    if mariadb-admin ping --silent 2>/dev/null; then
        break
    fi
    sleep 1
done

# Allow TCP 127.0.0.1 root login with empty password (matches render.yaml) and initialize schema once
mariadb -e "CREATE DATABASE IF NOT EXISTS invoiceflow_ai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mariadb -e "ALTER USER 'root'@'localhost' IDENTIFIED VIA mysql_native_password USING PASSWORD(''); GRANT ALL PRIVILEGES ON *.* TO 'root'@'127.0.0.1' IDENTIFIED BY '' WITH GRANT OPTION; FLUSH PRIVILEGES;"

HAS_USERS=$(mariadb -N -s -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='invoiceflow_ai' AND table_name='users';")
if [ "$HAS_USERS" = "0" ]; then
    mariadb invoiceflow_ai < /var/www/html/database/migrations/001_create_schema.sql
    mariadb invoiceflow_ai < /var/www/html/database/migrations/002_add_whatsapp.sql
    mariadb invoiceflow_ai < /var/www/html/database/seeders/001_seed_defaults.sql
    php -r '
        require "/var/www/html/config/app.php";
        $pdo = \App\Helpers\Database::getInstance();
        $hash = password_hash("Admin@674115", PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (role_id, name, email, password_hash, status, created_at, updated_at) VALUES (1, ?, ?, ?, \"active\", UTC_TIMESTAMP(), UTC_TIMESTAMP())")
            ->execute(["Administrator", "admin@invoiceflow.local", $hash]);
    '
fi

(
    while true; do
        php /var/www/html/cron/scheduler.php >> /var/www/html/storage/logs/cron.log 2>&1 || true
        sleep 60
    done
) &

exec apache2-foreground
EOF
RUN chmod +x /usr/local/bin/start-invoiceflow.sh

EXPOSE 80
CMD ["/usr/local/bin/start-invoiceflow.sh"]

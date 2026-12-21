FROM php:8.3-apache

# System dependencies & PHP extensions
RUN apt-get update && apt-get install -y \
    git unzip curl cron libzip-dev libpng-dev libjpeg-dev libfreetype6-dev \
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

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction

COPY . .

RUN mkdir -p storage/invoices storage/uploads storage/backups storage/logs storage/cache/mpdf \
    && chown -R www-data:www-data storage \
    && chmod -R 775 storage

# Background 1-minute scheduler loop + Apache foreground
RUN printf '#!/bin/bash\nset -e\n(\n  while true; do\n    php /var/www/html/cron/scheduler.php >> /var/www/html/storage/logs/cron.log 2>&1 || true\n    sleep 60\n  done\n) &\nexec apache2-foreground\n' > /usr/local/bin/start-invoiceflow.sh \
    && chmod +x /usr/local/bin/start-invoiceflow.sh

EXPOSE 80
CMD ["/usr/local/bin/start-invoiceflow.sh"]

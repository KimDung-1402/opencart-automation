FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
    libfreetype6-dev libjpeg62-turbo-dev libpng-dev libwebp-dev \
    libzip-dev libcurl4-openssl-dev libxml2-dev unzip git curl \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) gd mysqli pdo_mysql zip curl bcmath opcache \
    && pecl install pcov \
    && docker-php-ext-enable pcov \
    && a2enmod rewrite \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

RUN echo "pcov.enabled=1" >> /usr/local/etc/php/conf.d/docker-php-ext-pcov.ini \
    && echo "pcov.directory=/var/www/html" >> /usr/local/etc/php/conf.d/docker-php-ext-pcov.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# R-09 CI/CD resilience: use local zip if present, otherwise auto-download OpenCart 4.0.2.3 release
COPY . /tmp/docker_ctx/
RUN if [ -f /tmp/docker_ctx/opencart-4.0.2.3.zip ]; then \
        cp /tmp/docker_ctx/opencart-4.0.2.3.zip /tmp/opencart.zip; \
    else \
        curl -fsSL -L "https://github.com/opencart/opencart/releases/download/4.0.2.3/opencart-4.0.2.3.zip" -o /tmp/opencart.zip; \
    fi \
    && unzip -q /tmp/opencart.zip -d /tmp/oc \
    && UPLOAD_DIR=$(find /tmp/oc -maxdepth 2 -type d -name "upload" | head -n 1) \
    && cp -r "$UPLOAD_DIR"/* /var/www/html/ \
    && cp /var/www/html/config-dist.php /var/www/html/config.php \
    && cp /var/www/html/admin/config-dist.php /var/www/html/admin/config.php \
    && rm -rf /tmp/*

WORKDIR /var/www/html
RUN composer require --dev phpunit/phpunit:^10.5 --no-interaction \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

EXPOSE 80

FROM php:8.2-apache

WORKDIR /var/www/html

# PostgreSQL + MongoDB 드라이버 설치 (먼저)
RUN apt-get update && apt-get install -y libpq-dev git unzip vim\
    && pecl install mongodb \
    && docker-php-ext-enable mongodb \
    && docker-php-ext-install pdo_pgsql pgsql \
    && rm -rf /var/lib/apt/lists/*


COPY apache2/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY . /var/www/html/

RUN a2enmod proxy proxy_http headers ssl rewrite
RUN a2ensite 000-default
RUN chown -R www-data:www-data /var/www/html
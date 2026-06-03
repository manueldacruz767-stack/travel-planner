FROM php:7.4-apache

ENV APP_ENV=docker

RUN a2enmod rewrite headers

RUN docker-php-ext-install pdo pdo_mysql

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

RUN { \
    echo '<FilesMatch \.php$>'; \
    echo '    SetHandler application/x-httpd-php'; \
    echo '</FilesMatch>'; \
    echo 'DirectoryIndex disabled'; \
    echo 'DirectoryIndex index.php'; \
} > /etc/apache2/conf-available/docker-docroot.conf && \
    a2enconf docker-docroot

COPY . /var/www/html/

RUN mkdir -p /var/www/html/storage/cache /var/www/html/storage/logs && \
    chown -R www-data:www-data /var/www/html/storage && \
    chmod -R 775 /var/www/html/storage

EXPOSE 80

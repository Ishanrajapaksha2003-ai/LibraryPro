# Library Management System Pro - PHP 8.3 + Apache
FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql \
    && a2enmod headers rewrite \
    && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
    && printf '<Directory /var/www/html>\n    AllowOverride All\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/library.conf \
    && a2enconf library

WORKDIR /var/www/html
COPY . /var/www/html
COPY docker/entrypoint.sh /usr/local/bin/library-entrypoint
RUN chmod +x /usr/local/bin/library-entrypoint \
    && mkdir -p storage/cache database \
    && chown -R www-data:www-data storage database

ENV BASE_URL=http://localhost:8080 \
    DB_DRIVER=mysql DB_HOST=db DB_NAME=library_pro DB_USER=library DB_PASS=library

EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --start-period=40s --retries=3 \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1/index.php?route=auth/login") === false ? 1 : 0);'
ENTRYPOINT ["library-entrypoint"]
CMD ["apache2-foreground"]

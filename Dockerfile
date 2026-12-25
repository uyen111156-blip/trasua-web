# Website LePhare
FROM php:8.4-apache
RUN docker-php-ext-install pdo_mysql
ENV PORT=10000
RUN sed -i 's/80/${PORT}/g' /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf
COPY *.php /var/www/html/
COPY admin /var/www/html/admin
COPY css /var/www/html/css
COPY fonts /var/www/html/fonts
COPY images /var/www/html/images

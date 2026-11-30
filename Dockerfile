# Imagen para publicar en Render (servicio web gratuito con Docker)
FROM php:8.3-apache

# Extensión para conectarse a MySQL / TiDB
RUN docker-php-ext-install pdo_mysql

# Render indica el puerto en la variable PORT (por defecto 10000)
ENV PORT=10000
RUN sed -i 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf

COPY . /var/www/html/
RUN rm -f /var/www/html/local.sqlite && chown -R www-data:www-data /var/www/html

EXPOSE 10000

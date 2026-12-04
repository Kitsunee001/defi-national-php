FROM php:8.3-apache

# Autorise les fichiers .htaccess (protection de data/, inc/ et pages/)
RUN sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
 && printf 'DirectoryIndex index.php\n' > /etc/apache2/conf-enabled/index.conf

# Render fournit le port via $PORT (10000 par défaut)
ENV PORT=10000
RUN sed -ri 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -ri 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf

COPY . /var/www/html/
RUN rm -f /var/www/html/Dockerfile /var/www/html/render.yaml \
 && chown -R www-data:www-data /var/www/html/data

EXPOSE 10000
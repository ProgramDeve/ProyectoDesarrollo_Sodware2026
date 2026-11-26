FROM php:8.2-apache

# Habilitar mod_rewrite
RUN a2enmod rewrite

# Ajustar límites para subida de imágenes y tiempo de respuesta del scraper
RUN printf "upload_max_filesize = 20M\npost_max_size = 25M\nmax_execution_time = 120\n" \
    > /usr/local/etc/php/conf.d/visionprice.ini

# Copiar los archivos de la web al servidor de Apache
COPY . /var/www/html/

WORKDIR /var/www/html/

EXPOSE 80

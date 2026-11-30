FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends python3 python3-qrcode python3-pil ca-certificates libonig-dev && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql mbstring \
    && a2enmod headers rewrite
WORKDIR /var/www/tesla
COPY . /var/www/tesla/
COPY deploy/apache.conf /etc/apache2/sites-available/000-default.conf
# Windows/Git puede convertir scripts de shell a CRLF; el shebang de Linux exige LF.
# Normalizar dentro de la imagen también cubre clones anteriores con autocrlf=true.
RUN sed -i 's/\r$//' /var/www/tesla/bin/entrypoint.sh \
    && mkdir -p /var/www/tesla/var \
    && chown -R www-data:www-data /var/www/tesla/var /var/www/tesla/public \
    && chmod +x /var/www/tesla/bin/entrypoint.sh
EXPOSE 80
ENTRYPOINT ["/var/www/tesla/bin/entrypoint.sh"]

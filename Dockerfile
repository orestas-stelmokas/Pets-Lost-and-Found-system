FROM php:8.2-apache

RUN docker-php-ext-install mysqli pdo_mysql \
    && a2enmod rewrite

RUN printf 'upload_max_filesize=5M\npost_max_size=32M\n' \
    > /usr/local/etc/php/conf.d/uploads.ini

COPY docker/apache-security.conf /etc/apache2/conf-available/pet-security.conf
RUN a2enconf pet-security

# Development: bind mount in compose.yaml shows local PHP changes immediately.
# The same image also includes project code for use without a bind mount.
COPY . /var/www/html/

# Bind mount kataloge Apache turi galėti įrašyti naudotojų nuotraukas.
CMD ["sh", "-ec", "\
    mkdir -p /var/www/html/uploads; \
    if ! su -s /bin/sh www-data -c 'test -w /var/www/html/uploads'; then \
        chown www-data:www-data /var/www/html/uploads; \
        chmod u+rwx /var/www/html/uploads; \
    fi; \
    exec apache2-foreground"]

FROM php:8.4-apache-bookworm

ENV PORT=10000
WORKDIR /var/www/html

# Render mounts runtime secret files with access for group 1000.
RUN (getent group 1000 >/dev/null || groupadd --gid 1000 render-secrets) \
    && usermod --append --groups 1000 www-data

RUN docker-php-ext-install pdo_mysql \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf '%s\n' 'Listen ${PORT}' > /etc/apache2/ports.conf \
    && install -d -m 0770 -o www-data -g www-data storage \
    && php -r 'exit(extension_loaded("pdo_mysql") && extension_loaded("mbstring") && in_array("argon2id", password_algos(), true) ? 0 : 1);'

COPY deploy/apache.conf /etc/apache2/sites-available/000-default.conf
COPY autoload.php ./
COPY app/ app/
COPY config/defaults.php config/defaults.php
COPY public/ public/
COPY resources/views/ resources/views/

RUN apache2ctl -t

EXPOSE 10000

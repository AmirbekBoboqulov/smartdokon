FROM php:8.2-cli

LABEL org.opencontainers.image.revision="smartdokon-2bcbfce"

RUN docker-php-ext-install pdo_mysql

WORKDIR /var/www/html
COPY . /var/www/html

EXPOSE 8080

CMD ["sh", "-c", "php railway-init.php && php -S 0.0.0.0:${PORT:-8080} -t /var/www/html"]

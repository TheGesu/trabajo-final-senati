FROM composer:2
WORKDIR /app
COPY . .
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress --optimize-autoloader
EXPOSE 8086
ENTRYPOINT ["sh", "/app/container-start.sh"]

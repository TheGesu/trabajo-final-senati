#!/bin/sh
set -eu
export DB_DATABASE=/data/database.sqlite
mkdir -p /data
touch "$DB_DATABASE"
if [ ! -s /data/app-key ]; then
  umask 077
  php -r 'echo "base64:".base64_encode(random_bytes(32));' > /data/app-key
fi
export APP_KEY="$(cat /data/app-key)"
php artisan migrate --force
exec php artisan serve --host=0.0.0.0 --port=8086

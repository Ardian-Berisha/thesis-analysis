#!/bin/sh
set -eu

attempts=0
until php /usr/local/bin/wait-mysql.php; do
    attempts=$((attempts + 1))
    if [ "$attempts" -ge 60 ]; then
        echo "MySQL did not become ready" >&2
        exit 1
    fi
    sleep 1
done

php artisan migrate --force
exec "$@"

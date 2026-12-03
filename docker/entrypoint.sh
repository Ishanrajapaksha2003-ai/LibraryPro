#!/bin/sh
# Wait for the database, apply migrations, optionally load demo data, then start Apache.
set -e
cd /var/www/html

i=0
until php bin/migrate.php >/dev/null 2>&1; do
    i=$((i + 1))
    if [ "$i" -ge 40 ]; then
        echo "Database not reachable after 40 attempts - starting anyway (the app shows a friendly error page)." >&2
        break
    fi
    echo "Waiting for the database ($i/40)..."
    sleep 2
done

if [ "${DEMO_MODE:-0}" = "1" ] || [ "${DEMO_MODE:-}" = "true" ]; then
    php database/seed.php || true          # only loads data when the database is empty
fi

chown -R www-data:www-data storage database 2>/dev/null || true
exec docker-php-entrypoint "$@"

#!/usr/bin/env sh
set -e

cd /var/www/html

# Wait for the database (compose healthcheck covers most cases; this covers restarts).
attempts=0
until php artisan db:show --counts >/dev/null 2>&1 || [ "$attempts" -ge 30 ]; do
    attempts=$((attempts + 1))
    echo "Waiting for database ($attempts/30)…"
    sleep 2
done

php artisan config:cache
php artisan event:cache
php artisan route:cache
php artisan view:cache

case "$1" in
    web)
        if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
            php artisan migrate --force
            # Idempotent: syncs the YAML curriculum, never touches progress.
            php artisan db:seed --force
        fi
        exec /usr/bin/supervisord -c /etc/supervisor/supervisord.conf
        ;;
    queue)
        exec su -s /bin/sh www-data -c "php artisan queue:work --tries=1 --timeout=300 --sleep=3 --max-time=3600"
        ;;
    scheduler)
        exec su -s /bin/sh www-data -c "php artisan schedule:work"
        ;;
    *)
        exec "$@"
        ;;
esac

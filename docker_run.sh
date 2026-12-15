#!/usr/bin/env bash
# -------------------------------------------------------------------
# docker_run.sh — Entrypoint script for LBAW Laravel + Nginx container
#
# This script builds Laravel's caches from the configuration in the
# image, gives the web server write access to the runtime folders,
# and starts both PHP-FPM (background) and Nginx (foreground).
# -------------------------------------------------------------------
set -euo pipefail

cd /var/www

# Build Laravel's caches for production
# "optimize" runs config:cache, route:cache, event:cache and view:cache.
# Each of these deletes its old cache before building a new one, so a
# cache compiled from a local .env is never used.
# Configuration changes only take effect when the container restarts.
php artisan optimize

# Expose uploaded files: public/storage -> storage/app/public
php artisan storage:link

# Give the web server ownership of the runtime folders
# The artisan commands above run as root, but PHP-FPM runs as www-data
# and needs to write to storage (logs, sessions, cache).
chown -R www-data:www-data storage bootstrap/cache

# Run the scheduler once per minute as www-data so its locks and logs stay writable.
printf '%s\n' '* * * * * cd /var/www && /usr/local/bin/php artisan schedule:run --no-interaction >> /var/www/storage/logs/scheduler.log 2>&1' \
    | crontab -u www-data -
cron

# Start Reverb on loopback. nginx proxies the browser connections through /app/.
php artisan reverb:start --host=127.0.0.1 --port=8080 &
REVERB_PID=$!

# Wait until Reverb accepts connections before serving traffic.
REVERB_READY=0
for _ in $(seq 1 20); do
    if php -r '$s=@fsockopen("127.0.0.1",8080); if($s){fclose($s);exit(0);} exit(1);'; then
        REVERB_READY=1
        break
    fi

    if ! kill -0 "$REVERB_PID" 2>/dev/null; then
        echo "Reverb failed to start. Check the container logs above." >&2
        exit 1
    fi

    sleep 0.5
done

if [ "$REVERB_READY" -ne 1 ]; then
    echo "Reverb did not start in time." >&2
    exit 1
fi

# Start PHP-FPM in background
php-fpm -D

# Start nginx in foreground (keeps container alive)
exec nginx -g "daemon off;"

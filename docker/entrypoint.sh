#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

# 1. Bind Apache dynamically to Render / Railway / Fly.io PORT (default 8080)
PORT="${PORT:-8080}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# 2. Ensure a valid 32-byte Laravel APP_KEY (supports Render's generateValue string cleanly)
if [ -z "${APP_KEY:-}" ]; then
    export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
elif [[ "${APP_KEY}" != base64:* ]] && [ "${#APP_KEY}" -ne 32 ]; then
    export APP_KEY="base64:$(php -r 'echo base64_encode(hash("sha256", getenv("APP_KEY"), true));')"
fi

# 3. Auto-map common PaaS database environment variables (Render / Railway)
if [ -z "${DB_URL:-}" ] && [ -n "${DATABASE_URL:-}" ]; then
    export DB_URL="${DATABASE_URL}"
elif [ -z "${DB_URL:-}" ] && [ -n "${MYSQL_URL:-}" ]; then
    export DB_URL="${MYSQL_URL}"
fi

if [ -z "${DB_CONNECTION:-}" ]; then
    if [[ "${DB_URL:-}" == postgres* ]]; then
        export DB_CONNECTION="pgsql"
    elif [[ "${DB_URL:-}" == mysql* ]]; then
        export DB_CONNECTION="mysql"
    elif [[ "${DB_URL:-}" == mariadb* ]]; then
        export DB_CONNECTION="mariadb"
    else
        export DB_CONNECTION="sqlite"
        export DB_DATABASE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    fi
fi

if [ "${DB_CONNECTION}" = "sqlite" ]; then
    SQLITE_PATH="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "${SQLITE_PATH}")"
    touch "${SQLITE_PATH}"
    chown www-data:www-data "${SQLITE_PATH}"
fi

# 4. Ensure storage directories & public storage symlink exist and are writable
mkdir -p \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

php artisan storage:link --force || true

# 5. Run database migrations
php artisan migrate --force

# 6. Auto-seed demo & instructor accounts on first boot when users table is empty
if [ "${SEED_ON_BOOT:-true}" = "true" ]; then
    USER_COUNT="$(php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo \App\Models\User::query()->count();' 2>/dev/null || echo '0')"
    if [ "${USER_COUNT:-0}" = "0" ]; then
        echo "[QuestBoard] Empty database detected — seeding demo & admin accounts..."
        php artisan db:seed --force
    fi
fi

# 7. Optimize Laravel caches for production
php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache

echo "[QuestBoard] Starting Apache on port ${PORT} (DB_CONNECTION=${DB_CONNECTION})..."
exec apache2-foreground

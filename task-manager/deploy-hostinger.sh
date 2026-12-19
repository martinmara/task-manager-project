#!/usr/bin/env bash
set -eu

if [ ! -f .env ]; then
    echo "Create and configure .env before deploying." >&2
    exit 1
fi

grep -Eq '^APP_ENV=production$' .env || {
    echo "Set APP_ENV=production in .env." >&2
    exit 1
}
grep -Eq '^APP_DEBUG=(false|0)$' .env || {
    echo "Set APP_DEBUG=false in .env." >&2
    exit 1
}
grep -Eq '^APP_URL=https://[^[:space:]]+$' .env || {
    echo "Set APP_URL to the site's HTTPS URL in .env." >&2
    exit 1
}

php -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);' || {
    echo "PHP 8.3 or newer is required." >&2
    exit 1
}
node -e 'process.exit(Number(process.versions.node.split(".")[0]) >= 20 ? 0 : 1)' || {
    echo "Node.js 20 or newer is required to build the Vite assets." >&2
    exit 1
}

composer install --no-dev --optimize-autoloader --no-interaction

if ! grep -Eq '^APP_KEY=.+$' .env; then
    php artisan key:generate --force
fi

npm ci --include=dev --no-audit --no-fund
npm run build
chmod -R u+rwX storage bootstrap/cache
php artisan migrate --force
php artisan optimize:clear
php artisan optimize

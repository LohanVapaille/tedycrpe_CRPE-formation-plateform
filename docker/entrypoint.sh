#!/bin/sh
set -e

# Lien public/storage -> storage/app/public (fichiers uploadés)
[ -L public/storage ] || php artisan storage:link --force >/dev/null 2>&1 || true

# Migrations au démarrage (uniquement sur le conteneur web)
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force
fi

if [ "${SKIP_LARAVEL_CACHE:-false}" = "true" ]; then
    # Développement (code monté) : pas de cache, sinon les modifications ne s'affichent pas
    php artisan optimize:clear >/dev/null
else
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

exec "$@"

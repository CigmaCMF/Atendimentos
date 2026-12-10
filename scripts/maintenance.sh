#!/usr/bin/env bash
# Execução centralizada das ações do painel /maintenance. Só aceita nomes da lista abaixo.
set -u
cd "$(dirname "$0")/.." || exit 1
PHP="${PHP_BIN:-php}"

case "${1:-}" in
    migrate) "$PHP" artisan migrate --force ;;
    rollback) "$PHP" artisan migrate:rollback --step=1 --force ;;
    seed) "$PHP" artisan db:seed --force ;;
    status) "$PHP" artisan migrate:status ;;
    cache) "$PHP" artisan optimize:clear ;;
    optimize) "$PHP" artisan config:cache && "$PHP" artisan view:cache && "$PHP" artisan event:cache ;;
    about) "$PHP" artisan about ;;
    log_tail) tail -n 200 storage/logs/laravel.log ;;
    queue_restart) "$PHP" artisan queue:restart ;;
    horizon_terminate) "$PHP" artisan horizon:terminate ;;
    composer_install)
        export COMPOSER_HOME=/tmp/composer COMPOSER_ALLOW_SUPERUSER=1
        composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader 2>&1
        ;;
    permissions) chmod -R 0777 storage bootstrap/cache && echo "Permissões aplicadas a storage e bootstrap/cache." ;;
    *) echo "Ação inválida." >&2; exit 2 ;;
esac

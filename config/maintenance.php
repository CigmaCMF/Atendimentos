<?php

return [
    'enabled' => (bool) env('MAINTENANCE_ENABLED', false),
    'username' => (string) env('MAINTENANCE_USERNAME', 'admin'),
    'password' => (string) env('MAINTENANCE_PASSWORD', ''),
    'timeout' => 120,

    /* Lista fechada de ações; a chave é o único valor aceite e é repassada a scripts/maintenance.sh */
    'actions' => [
        'migrate' => ['group' => 'database', 'label' => 'Executar migrações', 'command' => 'php artisan migrate --force', 'confirm' => null],
        'rollback' => ['group' => 'database', 'label' => 'Reverter última migração', 'command' => 'php artisan migrate:rollback --step=1 --force', 'confirm' => 'Reverter o último lote de migrações? Esta ação pode apagar dados.'],
        'seed' => ['group' => 'database', 'label' => 'Executar seeders', 'command' => 'php artisan db:seed --force', 'confirm' => 'Executar o DatabaseSeeder? Pode alterar dados existentes (modelos de email/SMS, utilizadores).'],
        'status' => ['group' => 'database', 'label' => 'Estado das migrações', 'command' => 'php artisan migrate:status', 'confirm' => null],
        'cache' => ['group' => 'application', 'label' => 'Limpar caches', 'command' => 'php artisan optimize:clear', 'confirm' => null],
        'optimize' => ['group' => 'application', 'label' => 'Otimizar (caches)', 'command' => 'php artisan config:cache && view:cache && event:cache', 'confirm' => null],
        'about' => ['group' => 'application', 'label' => 'Informação da aplicação', 'command' => 'php artisan about', 'confirm' => null],
        'log_tail' => ['group' => 'application', 'label' => 'Últimas linhas do log', 'command' => 'tail -n 200 storage/logs/laravel.log', 'confirm' => null],
        'queue_restart' => ['group' => 'application', 'label' => 'Reiniciar workers das filas', 'command' => 'php artisan queue:restart', 'confirm' => null],
        'horizon_terminate' => ['group' => 'application', 'label' => 'Reiniciar Horizon', 'command' => 'php artisan horizon:terminate', 'confirm' => null],
        'composer_install' => ['group' => 'application', 'label' => 'Instalar dependências', 'command' => 'composer install --no-dev --optimize-autoloader', 'confirm' => 'Executar composer install? Pode demorar vários minutos e altera a pasta vendor.', 'timeout' => 600],
        'permissions' => ['group' => 'application', 'label' => 'Corrigir permissões', 'command' => 'chmod -R 0777 storage bootstrap/cache', 'confirm' => 'Aplicar permissões 0777 a storage e bootstrap/cache?'],
    ],
];

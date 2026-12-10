<?php

namespace App\Services;

use Throwable;

/** estado da instalação no servidor, mostrado só aos administradores */
class SystemStatusService
{
    /**
     * Migrações que existem no projeto mas ainda não foram aplicadas à base de dados.
     *
     * @return list<string>
     */
    public function pendingMigrations(): array
    {
        try {
            $migrator = app('migrator');
            $files = array_keys($migrator->getMigrationFiles([database_path('migrations')]));
            if (! $migrator->repositoryExists()) {
                return $files;
            }

            return array_values(array_diff($files, $migrator->getRepository()->getRan()));
        } catch (Throwable) {
            return [];
        }
    }
}

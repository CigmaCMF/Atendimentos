<?php

namespace App\Console\Commands;

use App\Services\DataImportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportApplicationData extends Command
{
    protected $signature = 'app:import-data {file : JSON snapshot path} {--dry-run : Validate without writing}';

    protected $description = 'Validate or import a JSON snapshot into the relational application tables.';

    public function handle(DataImportService $importer): int
    {
        $file = $this->argument('file');
        if (! is_file($file)) {
            $this->error('File not found.');

            return self::FAILURE;
        }
        $document = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        if ($this->option('dry-run')) {
            $this->line(json_encode($importer->dryRun($document), JSON_THROW_ON_ERROR));
        } else {
            $result = DB::transaction(function () use ($importer, $document): array {
                DB::table('application_settings')->where('key', 'system.data_lock')->lockForUpdate()->first();

                return $importer->import($document, preserveEdits: true);
            });
            $this->line(json_encode($result['imported'], JSON_THROW_ON_ERROR));
        }

        return self::SUCCESS;
    }
}

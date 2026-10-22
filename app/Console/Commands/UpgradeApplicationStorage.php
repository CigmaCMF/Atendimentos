<?php

namespace App\Console\Commands;

use App\Services\DataImportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UpgradeApplicationStorage extends Command
{
    protected $signature = 'app:upgrade-storage';

    protected $description = 'Convert the current application snapshot into operational relational records once.';

    public function handle(DataImportService $importer): int
    {
        if (DB::table('application_settings')->where('key', 'api_storage_initialized')->exists()) {
            $this->info('Operational API storage is already initialized.');

            return self::SUCCESS;
        }
        $state = DB::table('legacy_application_states')->where('id', 1)->first();
        if (! $state) {
            $this->info('No existing state to convert. New API records will use the relational tables.');
        } else {
            $data = json_decode($state->payload, true, flags: JSON_THROW_ON_ERROR);
            Storage::disk('local')->put('upgrade-backups/application-before-api-'.now()->format('Ymd-His').'.json', $state->payload);
            DB::transaction(function () use ($importer, $data): void {
                $importer->import(['dados' => $data]);
            });
            $this->info('Converted '.count($data['agend'] ?? []).' current appointments; private backup retained.');
        }
        DB::table('application_settings')->updateOrInsert(['key' => 'api_storage_initialized'], ['value' => 'true', 'created_at' => now(), 'updated_at' => now()]);

        return self::SUCCESS;
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('operators')) {
            return;
        }

        DB::table('operators')->orderBy('id')->chunkById(200, function ($operators): void {
            foreach ($operators as $operator) {
                $userId = DB::table('users')->whereRaw('LOWER(username) = ?', [mb_strtolower($operator->username)])->value('id');
                if (! $userId) {
                    continue;
                }

                DB::table('operators')->where('id', $operator->id)->whereNull('user_id')->update([
                    'user_id' => $userId,
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('operators')) {
            return;
        }

        DB::table('operators')->whereIn('user_id', function ($query): void {
            $query->select('id')->from('users')->whereNotNull('legacy_id');
        })->update(['user_id' => null, 'updated_at' => now()]);
    }
};

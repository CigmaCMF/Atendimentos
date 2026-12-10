<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Every request receives its own number (year/sequence, e.g. 2026/0042), which replaces the
     * Funchal Alerta code as the request identifier. The Funchal Alerta code becomes optional.
     */
    public function up(): void
    {
        Schema::create('request_number_sequences', function (Blueprint $table): void {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number');
        });
        Schema::table('service_requests', function (Blueprint $table): void {
            $table->string('request_number', 16)->nullable()->unique()->after('id');
            $table->string('request_code', 80)->nullable()->change();
        });

        $sequences = [];
        DB::table('service_requests')->orderByRaw('COALESCE(submitted_at, created_at)')->orderBy('id')
            ->select(['id', 'submitted_at', 'created_at'])
            ->chunk(500, function ($requests) use (&$sequences): void {
                foreach ($requests as $request) {
                    $year = (int) substr((string) ($request->submitted_at ?? $request->created_at ?? now()), 0, 4);
                    $sequences[$year] = ($sequences[$year] ?? 0) + 1;
                    DB::table('service_requests')->where('id', $request->id)->update(['request_number' => sprintf('%d/%04d', $year, $sequences[$year])]);
                }
            });
        foreach ($sequences as $year => $lastNumber) {
            DB::table('request_number_sequences')->insert(['year' => $year, 'last_number' => $lastNumber]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('service_requests')->whereNull('request_code')->update(['request_code' => DB::raw('request_number')]);
        Schema::table('service_requests', function (Blueprint $table): void {
            $table->dropUnique(['request_number']);
            $table->dropColumn('request_number');
            $table->string('request_code', 80)->nullable(false)->change();
        });
        Schema::dropIfExists('request_number_sequences');
    }
};

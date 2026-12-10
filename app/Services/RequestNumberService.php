<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Issues the request number (year/sequence, e.g. 2026/0042) that identifies each removal request.
 */
class RequestNumberService
{
    /**
     * Reserve the next number for the year of the given date. The sequence row is locked, so
     * simultaneous bookings never receive the same number.
     */
    public function next(?CarbonInterface $at = null): string
    {
        $year = (int) ($at ?? now())->format('Y');

        return DB::transaction(function () use ($year): string {
            DB::table('request_number_sequences')->insertOrIgnore(['year' => $year, 'last_number' => 0]);
            $last = (int) DB::table('request_number_sequences')->where('year', $year)->lockForUpdate()->value('last_number');
            DB::table('request_number_sequences')->where('year', $year)->update(['last_number' => $last + 1]);

            return sprintf('%d/%04d', $year, $last + 1);
        });
    }

    /**
     * After an import that kept numbers from a backup, make sure each year's sequence continues
     * after the highest number already used.
     */
    public function synchronise(): void
    {
        $highest = [];
        foreach (DB::table('service_requests')->whereNotNull('request_number')->pluck('request_number') as $number) {
            [$year, $sequence] = array_map('intval', explode('/', $number, 2));
            $highest[$year] = max($highest[$year] ?? 0, $sequence);
        }
        foreach ($highest as $year => $sequence) {
            DB::table('request_number_sequences')->insertOrIgnore(['year' => $year, 'last_number' => 0]);
            DB::table('request_number_sequences')->where('year', $year)->where('last_number', '<', $sequence)->update(['last_number' => $sequence]);
        }
    }
}

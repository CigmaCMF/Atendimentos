<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\SystemStatusService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PendingMigrationsNoticeTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function staff(): User
    {
        return User::factory()->create(['username' => 'operator-'.Str::random(8)]);
    }

    private function administrator(): User
    {
        $user = $this->staff();
        $user->roles()->attach(Role::query()->where('name', 'administrator')->firstOrFail());

        return $user;
    }

    public function test_administrators_are_told_in_the_settings_about_migrations_still_to_run_on_the_server(): void
    {
        $this->assertSame([], app(SystemStatusService::class)->pendingMigrations());
        DB::table('migrations')->where('migration', '2026_12_09_110000_add_work_order_number_to_appointments_table')->delete();
        $this->assertSame(['2026_12_09_110000_add_work_order_number_to_appointments_table'], app(SystemStatusService::class)->pendingMigrations());

        $admin = $this->administrator();
        $this->actingAs($admin)->get(route('management.settings'))->assertOk()
            ->assertViewHas('appMaintenance', ['migracoesPendentes' => ['2026_12_09_110000_add_work_order_number_to_appointments_table']]);
        $this->actingAs($admin)->get(route('management.agenda'))->assertOk()->assertViewHas('appMaintenance', null);
        $this->actingAs($this->staff())->get(route('management.agenda'))->assertOk()->assertViewHas('appMaintenance', null);
    }
}

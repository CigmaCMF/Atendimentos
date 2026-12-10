<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('notifications:sync')->everyMinute()->withoutOverlapping();

Schedule::command('horizon:snapshot')->everyFiveMinutes();

Schedule::command('sanctum:prune-expired --hours=24')->daily()->withoutOverlapping();

<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('notifications:sync')->everyMinute()->withoutOverlapping();

Schedule::command('horizon:snapshot')->everyFiveMinutes();

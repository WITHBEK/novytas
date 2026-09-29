<?php

use Illuminate\Support\Facades\Schedule;

// Requires the scheduler on the server: * * * * * php artisan schedule:run
Schedule::command('orders:expire-reservations')->everyFiveMinutes()->withoutOverlapping();

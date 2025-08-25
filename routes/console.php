<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;


Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

/*Artisan::command('notify:pending-renewals', function () {
    // Your logic here
})->purpose('Notify pending renewals')->schedule()->dailyAt('20:00');*/


Artisan::command('notify:pending-renewals', function () {
    // Your logic here
    \Log::info("vehicles===========111222");
})->purpose('Notify pending renewals')->schedule()->everyMinute();


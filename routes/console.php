<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Spatie\Health\Models\HealthCheckResultHistoryItem;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('backup:clean')->daily()->at('01:00');
Schedule::command('backup:run')->daily()->at('01:30');
Schedule::command('backup:monitor')->daily()->at('02:00');

Schedule::command('health:check')->everyMinute()->withoutOverlapping();

Schedule::command('model:prune', [
    '--model' => [HealthCheckResultHistoryItem::class],
])->daily();

Schedule::command('activitylog:clean', ['--force' => true])->daily();

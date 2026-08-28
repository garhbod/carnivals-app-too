<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;

it('targets the dedicated backups disk', function () {
    expect(config('backup.backup.destination.disks'))->toBe(['backups'])
        ->and(config('filesystems.disks.backups.root'))->toBe(storage_path('app/backups'));
});

it('dumps the default database connection', function () {
    expect(config('backup.backup.source.databases'))->toBe([config('database.default')]);
});

it('schedules backup and health commands', function () {
    $commands = collect($this->app->make(Schedule::class)->events())
        ->map(fn ($event) => (string) $event->command)
        ->implode(' ');

    expect($commands)
        ->toContain('backup:clean')
        ->toContain('backup:run')
        ->toContain('backup:monitor')
        ->toContain('health:check')
        ->toContain('model:prune');
});

it('runs health checks and persists results', function () {
    $this->artisan('health:check')->assertExitCode(0);

    $names = DB::table('health_check_result_history_items')->pluck('check_name');

    expect($names)->toContain('Database')
        ->and($names)->toContain('UsedDiskSpace')
        ->and(DB::table('health_check_result_history_items')->distinct('batch')->count())->toBe(1);
});

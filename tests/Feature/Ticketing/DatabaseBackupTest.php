<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

test('backup:database dumps mysql connections using mysqldump', function () {
    $directory = storage_path('framework/testing/backups-mysql');

    File::deleteDirectory($directory);

    config(['database.connections.backup_mysql' => [
        'driver' => 'mysql',
        'host' => '127.0.0.1',
        'port' => '3306',
        'database' => 'ticketing_it',
        'username' => 'ticketing',
        'password' => 'secret',
    ]]);

    Process::fake(['*' => Process::result("-- mysql dump\n")]);

    $this->artisan('backup:database', [
        '--connection' => 'backup_mysql',
        '--path' => $directory,
        '--keep' => 0,
    ])->assertSuccessful();

    $snapshots = File::glob($directory.'/ticketing-*.sql');

    expect($snapshots)->toHaveCount(1)
        ->and(File::get($snapshots[0]))->toBe("-- mysql dump\n");

    Process::assertRan(function ($process): bool {
        $command = is_array($process->command)
            ? implode(' ', $process->command)
            : (string) $process->command;

        return str_contains($command, 'mysqldump')
            && str_contains($command, '--defaults-extra-file=')
            && str_contains($command, '--no-tablespaces')
            && str_contains($command, 'ticketing_it');
    });

    DB::purge('backup_mysql');
    File::deleteDirectory($directory);
});

test('backup:database keeps only the requested number of mysql snapshots', function () {
    $directory = storage_path('framework/testing/backups-prune');

    File::deleteDirectory($directory);
    File::ensureDirectoryExists($directory);
    File::put($directory.'/ticketing-20200101-000000.sql', 'old');
    File::put($directory.'/ticketing-20200102-000000.sql', 'old');

    config(['database.connections.backup_prune' => [
        'driver' => 'mysql',
        'host' => '127.0.0.1',
        'port' => '3306',
        'database' => 'ticketing_it',
        'username' => 'ticketing',
        'password' => 'secret',
    ]]);

    Process::fake(['*' => Process::result("-- mysql dump\n")]);

    $this->artisan('backup:database', [
        '--connection' => 'backup_prune',
        '--path' => $directory,
        '--keep' => 2,
    ])->assertSuccessful();

    expect(File::glob($directory.'/ticketing-*.sql'))->toHaveCount(2);

    DB::purge('backup_prune');
    File::deleteDirectory($directory);
});

test('backup:database rejects connections that are not mysql', function () {
    config(['database.connections.backup_memory' => [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
    ]]);

    $this->artisan('backup:database', ['--connection' => 'backup_memory'])
        ->assertFailed();

    DB::purge('backup_memory');
});

test('backup:database is scheduled daily in the application timezone', function () {
    $event = collect(app(Schedule::class)->events())->first(
        fn ($event): bool => str_contains((string) $event->command, 'backup:database'),
    );

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 1 * * *')
        ->and($event->timezone)->toBe(config('app.timezone'));
});

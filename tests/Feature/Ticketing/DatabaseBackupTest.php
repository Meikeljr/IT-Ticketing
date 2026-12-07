<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

test('backup:database creates a snapshot that contains the current data', function () {
    $directory = storage_path('framework/testing/backups-snapshot');
    $database = storage_path('framework/testing/backup-source.sqlite');

    File::deleteDirectory($directory);
    File::delete($database);
    File::ensureDirectoryExists(dirname($database));
    File::put($database, '');

    config(['database.connections.backup_source' => [
        'driver' => 'sqlite',
        'database' => $database,
        'prefix' => '',
        'foreign_key_constraints' => true,
    ]]);

    DB::connection('backup_source')->statement(
        'CREATE TABLE tickets (id INTEGER PRIMARY KEY, title TEXT NOT NULL)',
    );
    DB::connection('backup_source')->insert(
        "INSERT INTO tickets (title) VALUES ('Tiket backup')",
    );

    $this->artisan('backup:database', [
        '--connection' => 'backup_source',
        '--path' => $directory,
        '--keep' => 0,
    ])->assertSuccessful();

    $snapshots = File::glob($directory.'/ticketing-*.sqlite');

    expect($snapshots)->toHaveCount(1);

    $snapshot = new PDO('sqlite:'.$snapshots[0]);

    expect($snapshot->query('SELECT title FROM tickets')->fetchColumn())
        ->toBe('Tiket backup');

    DB::purge('backup_source');
    File::delete($database);
    File::deleteDirectory($directory);
});

test('backup:database keeps only the requested number of snapshots', function () {
    $directory = storage_path('framework/testing/backups-prune');
    $database = storage_path('framework/testing/backup-source-prune.sqlite');

    File::deleteDirectory($directory);
    File::delete($database);
    File::ensureDirectoryExists($directory);
    File::put($database, '');
    File::put($directory.'/ticketing-20200101-000000.sqlite', 'old');
    File::put($directory.'/ticketing-20200102-000000.sqlite', 'old');

    config(['database.connections.backup_prune' => [
        'driver' => 'sqlite',
        'database' => $database,
        'prefix' => '',
        'foreign_key_constraints' => true,
    ]]);

    DB::connection('backup_prune')->statement(
        'CREATE TABLE tickets (id INTEGER PRIMARY KEY)',
    );

    $this->artisan('backup:database', [
        '--connection' => 'backup_prune',
        '--path' => $directory,
        '--keep' => 2,
    ])->assertSuccessful();

    expect(File::glob($directory.'/ticketing-*.sqlite'))->toHaveCount(2);

    DB::purge('backup_prune');
    File::delete($database);
    File::deleteDirectory($directory);
});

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
            && str_contains($command, '--no-tablespaces')
            && str_contains($command, 'ticketing_it');
    });

    DB::purge('backup_mysql');
    File::deleteDirectory($directory);
});

test('backup:database rejects connections that are not sqlite files', function () {
    config(['database.connections.backup_memory' => [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
    ]]);

    $this->artisan('backup:database', ['--connection' => 'backup_memory'])
        ->assertFailed();

    DB::purge('backup_memory');
});

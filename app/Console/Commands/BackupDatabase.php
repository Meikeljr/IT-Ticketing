<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class BackupDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'backup:database
        {--connection= : Database connection name (defaults to the default connection)}
        {--path= : Destination directory (defaults to storage/app/backups)}
        {--keep=7 : Number of newest snapshots to retain (0 keeps every snapshot)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a consistent SQLite database snapshot using VACUUM INTO';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $connectionName = $this->option('connection') ?: config('database.default');
        $connection = config("database.connections.{$connectionName}");

        if (($connection['driver'] ?? null) !== 'sqlite') {
            $this->error('Only SQLite connections can be backed up with VACUUM INTO.');

            return self::FAILURE;
        }

        $database = $connection['database'] ?? null;

        if (! is_string($database) || $database === '' || $database === ':memory:') {
            $this->error('The SQLite connection must point to a database file.');

            return self::FAILURE;
        }

        if (! File::exists($database)) {
            $this->error("Database file not found: {$database}");

            return self::FAILURE;
        }

        $directory = $this->option('path') ?: storage_path('app/backups');
        File::ensureDirectoryExists($directory);

        $destination = $directory.DIRECTORY_SEPARATOR.'ticketing-'.now()->format('Ymd-His').'.sqlite';
        $escapedDestination = str_replace("'", "''", $destination);

        DB::connection($connectionName)->statement("VACUUM INTO '{$escapedDestination}'");

        $this->info("Database backup created: {$destination}");

        $keep = (int) $this->option('keep');

        if ($keep > 0) {
            $this->pruneSnapshots($directory, $keep);
        }

        return self::SUCCESS;
    }

    /**
     * Remove older snapshots so only the newest ones remain.
     */
    private function pruneSnapshots(string $directory, int $keep): void
    {
        $snapshots = collect(File::glob($directory.DIRECTORY_SEPARATOR.'ticketing-*.sqlite'))
            ->sortDesc()
            ->values();

        $snapshots->slice($keep)->each(
            fn (string $snapshot): bool => File::delete($snapshot),
        );
    }
}

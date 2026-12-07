<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Finder\SplFileInfo;
use Throwable;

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
    protected $description = 'Create a consistent database snapshot using VACUUM INTO or mysqldump';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $connectionName = $this->option('connection') ?: config('database.default');
        $connection = config("database.connections.{$connectionName}");

        if (! is_array($connection)) {
            $this->error("Database connection [{$connectionName}] is not configured.");

            return self::FAILURE;
        }

        $driver = $connection['driver'] ?? null;
        $directory = $this->option('path') ?: storage_path('app/backups');
        File::ensureDirectoryExists($directory);

        $destination = $this->createSnapshot($connectionName, $connection, $driver, $directory);

        if ($destination === null) {
            return self::FAILURE;
        }

        $this->info("Database backup created: {$destination}");

        $keep = (int) $this->option('keep');

        if ($keep > 0) {
            $this->pruneSnapshots($directory, $keep);
        }

        return self::SUCCESS;
    }

    /**
     * Create a snapshot and return its path, or null when the connection is unsupported.
     *
     * @param  array<string, mixed>  $connection
     */
    private function createSnapshot(string $connectionName, array $connection, mixed $driver, string $directory): ?string
    {
        return match ($driver) {
            'sqlite' => $this->createSqliteSnapshot($connectionName, $connection, $directory),
            'mysql' => $this->createMysqlSnapshot($connection, $directory),
            default => $this->unsupportedDriver($driver),
        };
    }

    /**
     * Create a consistent SQLite snapshot using VACUUM INTO.
     *
     * @param  array<string, mixed>  $connection
     */
    private function createSqliteSnapshot(string $connectionName, array $connection, string $directory): ?string
    {
        $database = $connection['database'] ?? null;

        if (! is_string($database) || $database === '' || $database === ':memory:') {
            $this->error('The SQLite connection must point to a database file.');

            return null;
        }

        if (! File::exists($database)) {
            $this->error("Database file not found: {$database}");

            return null;
        }

        $destination = $directory.DIRECTORY_SEPARATOR.'ticketing-'.now()->format('Ymd-His').'.sqlite';
        $escapedDestination = str_replace("'", "''", $destination);

        DB::connection($connectionName)->statement("VACUUM INTO '{$escapedDestination}'");

        return $destination;
    }

    /**
     * Create a MySQL snapshot using mysqldump.
     *
     * @param  array<string, mixed>  $connection
     */
    private function createMysqlSnapshot(array $connection, string $directory): ?string
    {
        $database = $connection['database'] ?? null;

        if (! is_string($database) || $database === '') {
            $this->error('The MySQL connection must specify a database name.');

            return null;
        }

        $credentialsPath = tempnam(sys_get_temp_dir(), 'ticketing-db-');

        if ($credentialsPath === false) {
            $this->error('Unable to create a temporary MySQL credentials file.');

            return null;
        }

        try {
            File::put($credentialsPath, $this->mysqlCredentials($connection));
            @chmod($credentialsPath, 0600);

            $result = Process::timeout(300)->run([
                'mysqldump',
                '--defaults-extra-file='.$credentialsPath,
                '--single-transaction',
                '--quick',
                '--routines',
                '--triggers',
                '--no-tablespaces',
                '--set-gtid-purged=OFF',
                $database,
            ]);

            if ($result->failed()) {
                $this->error('mysqldump failed: '.trim($result->errorOutput()));

                return null;
            }

            $destination = $directory.DIRECTORY_SEPARATOR.'ticketing-'.now()->format('Ymd-His').'.sql';
            File::put($destination, $result->output());

            return $destination;
        } catch (Throwable $exception) {
            $this->error('mysqldump failed: '.$exception->getMessage());

            return null;
        } finally {
            File::delete($credentialsPath);
        }
    }

    /**
     * Build a temporary MySQL option file so the password is not exposed in the process list.
     *
     * @param  array<string, mixed>  $connection
     */
    private function mysqlCredentials(array $connection): string
    {
        $values = [
            'host' => (string) ($connection['host'] ?? '127.0.0.1'),
            'port' => (string) ($connection['port'] ?? '3306'),
            'user' => (string) ($connection['username'] ?? 'root'),
        ];

        $password = (string) ($connection['password'] ?? '');

        if ($password !== '') {
            $values['password'] = $password;
        }

        $lines = ['[client]'];

        foreach ($values as $key => $value) {
            $lines[] = $key.'='.$this->optionFileValue($value);
        }

        return implode(PHP_EOL, $lines).PHP_EOL;
    }

    private function optionFileValue(string $value): string
    {
        return '"'.addcslashes($value, '\\"').'"';
    }

    /**
     * Report an unsupported driver and return null.
     */
    private function unsupportedDriver(mixed $driver): null
    {
        $this->error("Unsupported database driver [{$driver}]. Only sqlite and mysql are supported.");

        return null;
    }

    /**
     * Remove older snapshots so only the newest ones remain.
     */
    private function pruneSnapshots(string $directory, int $keep): void
    {
        $snapshots = collect(File::files($directory))
            ->filter(fn (SplFileInfo $snapshot): bool => preg_match(
                '/^ticketing-\d{8}-\d{6}\.(sqlite|sql)$/',
                $snapshot->getFilename(),
            ) === 1)
            ->sortByDesc(fn (SplFileInfo $snapshot): string => $snapshot->getFilename())
            ->values();

        $snapshots->slice($keep)->each(
            fn (SplFileInfo $snapshot): bool => File::delete($snapshot->getPathname()),
        );
    }
}

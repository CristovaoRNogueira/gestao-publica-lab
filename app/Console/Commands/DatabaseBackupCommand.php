<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class DatabaseBackupCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:backup-db';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Creates a database backup and stores it on the configured backup disk';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting database backup...');

        $dbHost = env('DB_HOST');
        $dbPort = env('DB_PORT', 5432);
        $dbName = env('DB_DATABASE');
        $dbUser = env('DB_USERNAME');
        $dbPass = env('DB_PASSWORD');

        if (!$dbHost || !$dbName || !$dbUser) {
            $this->error('Database configuration is incomplete.');
            return 1;
        }

        $timestamp = now()->format('Y-m-d_H-i-s');
        $sqlFilename = "backup_{$dbName}_{$timestamp}.sql";
        $gzFilename = "{$sqlFilename}.gz";
        $tempDir = storage_path('app/private/temp');
        $sqlFile = $tempDir . '/' . $sqlFilename;
        $gzFile = $tempDir . '/' . $gzFilename;

        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        // Executando pg_dump sem shell string interpolation
        $command = [
            'pg_dump',
            '-h', $dbHost,
            '-p', $dbPort,
            '-U', $dbUser,
            '-f', $sqlFile,
            $dbName
        ];

        $process = new Process($command);
        $process->setTimeout(600); // 10 minutes timeout

        // Passando a senha pelo env do processo
        $env = array_merge($_SERVER, $_ENV, ['PGPASSWORD' => $dbPass]);
        $process->setEnv($env);

        try {
            $process->mustRun();

            if (!file_exists($sqlFile) || filesize($sqlFile) < 100) {
                $this->error('Backup file was not created or is suspiciously small.');
                if (file_exists($sqlFile)) unlink($sqlFile);
                return 1;
            }

            // Gzip the file separately
            $gzipProcess = new Process(['gzip', '-f', $sqlFile]);
            $gzipProcess->setTimeout(300);
            $gzipProcess->mustRun();

            if (!file_exists($gzFile) || filesize($gzFile) < 100) {
                $this->error('Gzip failed to compress the backup file.');
                if (file_exists($gzFile)) unlink($gzFile);
                if (file_exists($sqlFile)) unlink($sqlFile);
                return 1;
            }

            $disk = env('BACKUP_DISK', 'local');
            $this->info("Backup created successfully. Uploading to disk: {$disk}...");

            $fileStream = fopen($gzFile, 'r');
            Storage::disk($disk)->put("backups/{$gzFilename}", $fileStream);
            fclose($fileStream);

            // Cleanup
            unlink($gzFile);

            $this->info('Backup process completed successfully.');
            Log::info("Database backup completed successfully", ['file' => "backups/{$gzFilename}", 'disk' => $disk]);
            return 0;

        } catch (ProcessFailedException $exception) {
            $this->error('The backup process failed.');
            Log::error('Database backup failed', ['error' => 'Process execution failed with non-zero exit code. Password redacted.']);

            if (file_exists($sqlFile)) unlink($sqlFile);
            if (file_exists($gzFile)) unlink($gzFile);

            return 1;
        }
    }
}

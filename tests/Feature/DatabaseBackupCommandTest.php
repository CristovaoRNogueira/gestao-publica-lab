<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseBackupCommandTest extends TestCase
{
    public function test_backup_fails_when_pg_dump_fails_and_returns_error_code()
    {
        // Forçamos uma configuração de banco inválida para garantir que o pg_dump falhe.
        Config::set('database.connections.pgsql.port', '9999');
        Config::set('database.connections.pgsql.host', 'invalid_host');

        Storage::fake('local');

        // A execução deve falhar porque o pg_dump vai retornar exit code != 0
        $this->artisan('app:backup-db')
            ->assertExitCode(1);

        // Nenhuma sobra no storage local fake
        $this->assertEmpty(Storage::disk('local')->allFiles('backups'));

        // Nenhuma sobra no temp folder
        $tempFiles = glob(storage_path('app/private/temp/backup_*.sql*'));
        $this->assertEmpty($tempFiles);
    }
}

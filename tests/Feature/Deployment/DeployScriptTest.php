<?php

namespace Tests\Feature\Deployment;

use Tests\TestCase;

class DeployScriptTest extends TestCase
{
    public function test_deploy_script_requires_commit()
    {
        $deployScript = file_get_contents(base_path('scripts/deploy-production.sh'));

        $this->assertStringContainsString('if [ $# -eq 0 ]; then', $deployScript, 'Deploy script should check for arguments.');
        $this->assertStringContainsString('echo "❌ Error: Commit SHA or branch name is required."', $deployScript);
    }

    public function test_deploy_script_recreates_nginx()
    {
        $deployScript = file_get_contents(base_path('scripts/deploy-production.sh'));

        $this->assertStringContainsString('up -d --force-recreate nginx', $deployScript, 'Deploy script must recreate nginx to prevent stale IP upstream issues.');
    }

    public function test_deploy_script_checks_pending_migrations()
    {
        $deployScript = file_get_contents(base_path('scripts/deploy-production.sh'));

        $this->assertStringContainsString('php artisan migrate:status', $deployScript, 'Deploy script should check migration status before forcing.');
        $this->assertStringContainsString('grep -q "Pending"', $deployScript, 'Deploy script should parse Pending status.');
    }

    public function test_deploy_script_requires_aws_local_config()
    {
        $deployScript = file_get_contents(base_path('scripts/deploy-production.sh'));
        $this->assertStringContainsString('AWS_CONFIG="compose.aws.local.yaml"', $deployScript);
        $this->assertStringContainsString('if [ ! -f "$AWS_CONFIG" ]; then', $deployScript);
        $this->assertStringContainsString('-f compose.yaml -f compose.production.yaml -f $AWS_CONFIG', $deployScript);
    }

    public function test_backup_script_uses_postgres_directly()
    {
        $backupScript = file_get_contents(base_path('scripts/backup-production.sh'));
        $this->assertStringContainsString('exec -T postgres', $backupScript, 'Backup must run on postgres container directly.');
        $this->assertStringContainsString('pg_dump', $backupScript);
        $this->assertStringContainsString('gzip -t', $backupScript, 'Backup must be validated with gzip -t.');
    }
}

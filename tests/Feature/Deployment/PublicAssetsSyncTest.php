<?php

namespace Tests\Feature\Deployment;

use Tests\TestCase;

class PublicAssetsSyncTest extends TestCase
{
    public function test_nginx_security_headers_were_removed()
    {
        $nginxConfig = file_get_contents(base_path('docker/nginx/default.prod.conf'));

        $this->assertStringNotContainsString('add_header X-Frame-Options', $nginxConfig, 'Nginx config should not add X-Frame-Options directly.');
        $this->assertStringNotContainsString('add_header X-Content-Type-Options', $nginxConfig, 'Nginx config should not add X-Content-Type-Options directly.');
    }

    public function test_storage_init_is_idempotent_and_protects_storage()
    {
        $composeConfig = file_get_contents(base_path('compose.production.yaml'));

        // Assert storage-init uses build from workspace instead of alpine
        $this->assertStringContainsString('dockerfile: docker/workspace/Dockerfile.prod', $composeConfig);

        // Assert it clears old build folder
        $this->assertStringContainsString('rm -rf /shared_public/build', $composeConfig);

        // Assert it copies files from the static directory outside of VOLUME
        $this->assertStringContainsString('cp -a /opt/sgpc-public/. /shared_public/', $composeConfig);

        // Assert it creates symlink using relative path or pointing to storage safely
        $this->assertStringContainsString('ln -snf ../storage/app/public /shared_public/storage', $composeConfig);
    }
}
